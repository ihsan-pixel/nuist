<?php

// Run only against an explicitly configured local/testing MySQL database:
// php tests/Support/SmartEventMySqlConcurrencyHarness.php 5
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$workers = max(3, min(5, (int) ($argv[1] ?? 5)));
$connection = config('database.default'); $database = config("database.connections.{$connection}.database");
if ($connection !== 'mysql' || ! str_contains((string) $database, 'local')) { fwrite(STDERR, "Refusing to run: expected local MySQL, got {$connection}/{$database}\n"); exit(2); }
if (! function_exists('pcntl_fork')) { fwrite(STDERR, "pcntl is required\n"); exit(2); }

$suffix = bin2hex(random_bytes(4));
$event = App\Models\SmartEvent::create(['name' => 'CONCURRENCY TEST '.$suffix, 'slug' => 'concurrency-'.$suffix, 'status' => 'published', 'created_by' => App\Models\User::where('role', 'super_admin')->value('id') ?: 1]);
$participant = $event->participants()->create(['participant_number' => 'CON-'.$suffix, 'full_name' => 'Concurrency Test']);
$raw = bin2hex(random_bytes(32)); $card = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => $participant->participant_number, 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]);
$barrier = sys_get_temp_dir().'/smart-event-barrier-'.$suffix; touch($barrier); $children = []; $start = microtime(true);
for ($i = 0; $i < $workers; $i++) { $pid = pcntl_fork(); if ($pid === 0) { while (file_exists($barrier)) usleep(1000); Illuminate\Support\Facades\DB::purge('mysql'); try { $eventForWorker = App\Models\SmartEvent::on('mysql')->findOrFail($event->id); $request = Illuminate\Http\Request::create('/smart-event/registration', 'POST', ['token'=>$raw,'idempotency_key'=>'harness-'.$i,'device_identifier'=>'harness-'.$i]); $request->setUserResolver(fn () => App\Models\User::on('mysql')->find(1)); app(App\Services\SmartEventRegistrationService::class)->register($request, $eventForWorker, $request->all()); exit(0); } catch (Throwable $e) { fwrite(STDERR, "worker {$i}: {$e->getMessage()}\n"); exit(1); } } $children[] = $pid; }
unlink($barrier); $failed = 0; foreach ($children as $pid) { pcntl_waitpid($pid, $status); if (pcntl_wexitstatus($status) !== 0) $failed++; }
Illuminate\Support\Facades\DB::purge('mysql'); $event = $event->fresh(); $count = $event->registrations()->count(); $elapsed = round((microtime(true) - $start) * 1000, 2); $event->registrations()->delete(); $event->cards()->delete(); $event->participants()->delete(); $event->delete();
printf("workers=%d registrations=%d failed_workers=%d elapsed_ms=%s\n", $workers, $count, $failed, $elapsed);
exit($count === 1 && $failed === 0 ? 0 : 1);
