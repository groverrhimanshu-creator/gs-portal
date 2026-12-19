# e-Transfer, CAD/USD only, time zones

## What changed
1. **Interac e-Transfer (Canadian students).** Billing page shows a second card for students whose country is Canada:
   pick classes, see the amount to send and the e-Transfer email, then enter the transaction number and/or upload the receipt
   (jpg, png or pdf, 5 MB). The request waits on Payments > Interac e-Transfers. Approving it adds the classes exactly like
   "Mark as paid" (amount ÷ price per class, leftover kept as credit). Turning it down needs a reason, which the student sees.
   - The same transaction number cannot be submitted twice (unless the earlier one was turned down).
   - A student can have at most 3 requests waiting.
   - Approve / turn down is head coordinator only (same as Mark as paid). Divya sees the requests but not the buttons.
   - The sidebar shows "Payments (2)" when requests are waiting.
2. **CAD and USD only.** India / INR and UPI were removed from the forms. Each student is billed in their own currency.
3. **Time zones.** Teachers and coordinators are always India time (IST); the field is fixed. For students the time zone is a
   required choice when enrolling (more zones added: Saskatchewan, Newfoundland, Arizona, Alaska, Hawaii, Brisbane, Adelaide).
   Students always see class times in their own time zone.

## Install
1. Extract over the project (overwrite).
2. `.env`:
       ETRANSFER_EMAIL=payments@thegeniussquad.com     # the address students send e-Transfers to
       ETRANSFER_NOTE=                                  # optional, e.g. "Auto-deposit is on"
3. `php artisan migrate --force`     (creates etransfer_payments)
4. `php artisan optimize:clear` then on live `php artisan config:cache && php artisan route:cache && php artisan view:cache`
   (config:cache is needed so the new config/portal.php is read).
5. Receipts are saved in storage/app/private/etransfers (not public). Make sure storage is writable.
