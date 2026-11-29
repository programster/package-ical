Testing
=======

The tests are smoke tests, with no PHPUnit. They make calendars and check their text, including that a user's input
can't add lines to it, and run the README's examples.

```bash
composer install
php testing/main.php
```

To test every supported version of PHP, each in its own Docker container, then run PHPStan:

```bash
testing/run-all-php-versions.sh
```
