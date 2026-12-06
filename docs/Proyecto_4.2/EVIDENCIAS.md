# Evidencias del workflow

Las ejecuciones se obtienen del mismo pull request contra `main`. La primera contiene un fallo controlado en una prueba existente; el siguiente commit restaura la aserción correcta.

## Ejecución fallida

Pendiente de ejecución en GitHub Actions.

## Ejecución satisfactoria

Pendiente de ejecución en GitHub Actions.

## Corrección

El fallo controlado cambia temporalmente la aserción de la prueba unitaria de ejemplo de `assertTrue(true)` a `assertTrue(false)`. La prueba falla porque la condición esperada no se cumple. El commit correctivo restaura la aserción original; la suite vuelve a pasar porque el test comprueba su condición verdadera y el código de la aplicación no se modifica.
