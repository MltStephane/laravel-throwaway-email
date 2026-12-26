# Working on this package

- `composer check` runs Pint, PHPStan and the tests. It must pass before each commit.
- `src/Domain.php` reads the domain of an address, `src/Detector.php` decides, `src/Rules/NotThrowaway.php` applies the mode and sends the event.
- Never edit `resources/lists/domains.txt` by hand: run `composer update-list`. Add a provider that must never be refused to `bin/protected-domains.txt`.
- No network call at runtime, and no full email address in an event, a log or the output of `throwaway:audit`.
- A new way to write an address that slips through gets a line in the dataset of `tests/Feature/DetectorTest.php`.
- A change visible to users also updates `README.md` and `resources/boost/guidelines/core.blade.php`.
