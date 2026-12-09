.PHONY: all dev ci ci-install install build release watch start stop clean

all: install build

dev: install watch

ci: ci-install build

ci-install:
	composer install --no-dev --no-interaction --optimize-autoloader
	pnpm i

install:
	composer install
	pnpm i

build:
	pnpm build

release:
	rm -rf release/jcore-maailma
	mkdir -p release/jcore-maailma
	rsync -a --exclude=.distignore --exclude-from=.distignore ./ release/jcore-maailma/
	cd release && zip -qr jcore-maailma.zip jcore-maailma

watch:
	pnpm run watch

start:
	pnpm run env:start

stop:
	pnpm run env:stop

clean:
	rm -rf node_modules
	rm -rf build
	rm *.zip
