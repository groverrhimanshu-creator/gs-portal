# Trial fixes

1. Recording links disappearing: `recording_url` was missing from ClassSession's $fillable, so the save was silently ignored.
   Fixed in app/Models/ClassSession.php. Links saved BEFORE this fix were never stored, so paste them again.

2. Test logins for the client (a linked test teacher + test student with 5 classes and 3 sample classes):
       php artisan portal:test-users
   Prints both logins. Remove when finished:
       php artisan portal:test-users --remove

Upload, then: php artisan optimize:clear   (and config:cache / route:cache / view:cache on live). No migration needed.
