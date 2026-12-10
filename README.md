# SiteDeck

A small PHP and SQLite index for local development websites. Add projects by hand, then open them from a responsive grid. The page HTML is built with [HealDocument](https://github.com/trp-solutions/HealDocument), included under `lib/HealDocument`.

## Run

Requires PHP with the PDO SQLite extension enabled.

```sh
php -S localhost:8000 -t http
```

Open <http://localhost:8000>. SQLite creates `data/projects.sqlite` automatically the first time the page loads, outside the `http` document root. Project links accept any valid `http` or `https` address, including localhost and external domains.

HealDocument is distributed here under the Apache License 2.0; see `lib/HealDocument/LICENSE`.
