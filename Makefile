.PHONY: check test lint

check: lint test

lint:
	find src tests examples -name '*.php' -print0 | xargs -0 -n1 php -l

test:
	vendor/bin/phpunit

release-check: check
	composer validate --no-check-publish
