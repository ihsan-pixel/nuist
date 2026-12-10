# Welcome Queue Architecture

Registration commits first. An after-commit callback creates one idempotent welcome job unless public welcome opt-out is set. Displays claim with MySQL `FOR UPDATE SKIP LOCKED`, display identifier, and a hashed lease token. Acknowledgement requires the current display and token. Expired claims return to pending; failed jobs retry up to three attempts. Queue failures cannot roll back registration.
