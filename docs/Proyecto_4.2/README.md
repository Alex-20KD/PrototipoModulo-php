# Proyecto grupal 4.2 — Validación automática

Repositorio: <https://github.com/Alex-20KD/PrototipoModulo-php>

## Qué activa el flujo

El workflow `.github/workflows/ci.yml` se ejecuta al hacer `push` a `main` y al abrir o actualizar un pull request cuyo destino sea `main`. Los cambios de una rama de trabajo se validan mediante el pull request; no se publica directamente sobre la rama protegida.

## Dependencias

El proyecto requiere PHP 8.4: así lo fija `composer.lock` en su plataforma y lo declara `.php-version`. GitHub Actions configura PHP 8.4 e instala las dependencias bloqueadas con:

```sh
composer install --prefer-dist --no-progress --no-interaction
```

En un entorno local con PHP 8.4 y Composer:

```sh
composer install
```

La suite de integración utiliza un servicio MySQL efímero del workflow. Para reproducirla localmente, configura una base de pruebas aislada mediante tu `.env` local; no uses la base de datos de desarrollo compartida ni agregues valores reales de entorno a la documentación o al repositorio.

## Validaciones

El workflow ejecuta dos jobs independientes:

- **`lint`**: instala dependencias, ejecuta `php -l` sobre los archivos PHP de la aplicación y `artisan`, y verifica el formato con `vendor/bin/pint --test`.
- **`tests`**: inicia MySQL, crea un `.env` temporal desde `.env.example`, genera una clave efímera y ejecuta la suite existente con `php artisan test`.

No se añaden pruebas automatizadas para esta práctica. El workflow ejecuta las pruebas que ya existen en `tests/`.

## Condición para desplegar

El job `deploy` requiere que `lint` y `tests` finalicen correctamente. Además, solo se ejecuta para un evento `push` a `main`; no se ejecuta en pull requests. Construye la imagen Docker etiquetada con el SHA del commit y la marca como lista. No publica la imagen en un registro ni usa secretos de despliegue.

## Reproducir localmente

En un checkout desechable sin un `.env` preexistente, y con PHP 8.4, Composer, Docker y una base MySQL de pruebas aislada disponibles:

```sh
composer install --prefer-dist --no-progress --no-interaction
cp .env.example .env
php artisan key:generate
find app bootstrap config database public routes tests -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
php -l artisan
vendor/bin/pint --test
php artisan test
docker build --tag prototipomodulo-php:local .
```

Ejecuta estos pasos en un entorno de prueba desechable y configura allí la conexión de `.env` a una base MySQL de pruebas. No sobrescribas un `.env` local existente ni conectes las pruebas a la base compartida. En Actions, la base se crea como servicio temporal y no depende del `.env` del desarrollador.

## Evidencias de ejecuciones

Las URLs y extractos de la ejecución controladamente fallida y de la ejecución satisfactoria se registran en [EVIDENCIAS.md](EVIDENCIAS.md) una vez que ambas finalicen en el mismo pull request.
