# Compatibilidad de entradas y salidas con el sistema anterior (requerimientos b y d)

Consultas hechas sobre la copia `STORE_PRUEBAS.FDB` (restaurada de `STOREFF.FDB`). Solo lectura.

## 1. ¿De dónde sale la cuenta de cada "Detalle Mov."?

El sistema anterior guarda sus cuentas en `CONFIGURACION` (`CATEGORIA = 'CUENTAS'`):

```sql
select k.PARAMETRO, k.VALOR, c.DETALLE
from CONFIGURACION k left join CUENTAS c on c.LINK = trim(k.VALOR)
where k.CATEGORIA = 'CUENTAS';
```

| Detalle Mov. | Clase | Parámetro | Cuenta | Evidencia |
|---|---|---|---|---|
| Merma | salida | `CUENTA_MERMAS` | `593109` Mermas | `salidas.xlsx`; asientos DUAL 7939 y 207573 |
| Salidas | salida | `CUENTA_DESCARGAS` | `5932` Utilidades Empresa | asiento DUAL 40934 |
| Sobrantes | entrada | `CUENTA_UTILIDADES` | `5932` Utilidades Empresa | asiento DUAL 44942 |

La web lee la cuenta de `CONFIGURACION` en cada registro (`App\Enums\MotivoMovimiento::parametro()`),
así respeta lo que tenga configurado cada local. Si falta el parámetro usa la cuenta de la tabla.

Contrapartidas encontradas en `TIPO_SESION = 3`:

```sql
select r.ULINK, c.DETALLE, count(*), max(r.DETALLE)
from REGISTRO r left join CUENTAS c on c.LINK = r.ULINK
where r.TIPO_SESION = 3 and r.ULINK not starting with '20801'
group by r.ULINK, c.DETALLE order by 3 desc;
```

Las de `421201`, `421202`, `1041`, `1631` y `1051` son **compras** (con `PU`, `IGV` y `NUMOP`), otro formulario; no son parte de este requerimiento.

## 2. TURNO

```sql
select TURNO, count(*) from REGISTRO group by TURNO;
```

Valores: −1 (ajustes antiguos), 0 (582 467 filas), 1, 2, 3 y 7. `salidas.xlsx` confirma **Mañana = 0**.
Se toman Tarde = 1 y Noche = 2 (`App\Enums\Turno`). **Pendiente de confirmar con el docente.**

## 3. ¿Existe NOREG 642952?

```sql
select * from REGISTRO where NOREG between 642950 and 642957;
```

No: la copia es anterior (máximo NOREG 628 086, `GENNROREG` en 628 248). Los NOREG del Excel salen de la base del docente.

## 4. Asientos reales usados como referencia

```sql
select * from REGISTRO where DUAL in (7939, 40934, 44942) order by DUAL, NOREG;
```

- **Merma sin glosa** (DUAL 7939): `Merma  1 NIU 7758574003776;` y `Stock Merma  1 NIU 7758574003776;`.
- **Sobrantes de 2 productos** (DUAL 44942):
  - graba **primero las 2 contrapartidas y después las 2 líneas de producto**;
  - la línea de producto escribe la cantidad con signo y 2 decimales: `Stock Sobrantes  -3.00 NIU 7750182000796;`.
- En todos, DUAL = NOREG − 1 de la primera línea: es un número de `GENNROREG` tomado antes de las líneas (igual que el Excel: DUAL 642952, líneas 642953 y 642954).

## 5. Reglas que aplica la web (`App\Services\Almacen\LineasEntradaSalida`)

| Campo | Valor |
|---|---|
| DUAL | `GEN_ID(GENNROREG, 1)` antes de las líneas |
| NOREG | contrapartidas de todos los productos y luego las líneas de producto |
| DETALLE contrapartida | `{motivo} {glosa}[ {Doc} Nº{documento};] {cantidad} {unidad} {código};` |
| DETALLE producto | `Stock ` + lo anterior, cortado a **64** caracteres |
| CANTIDAD / MONTO | salida: contrapartida +, producto −; entrada: al revés. MONTO = cantidad × PC |
| PC = PV | costo del producto |
| TURNO, FECHA | los del formulario |
| NICK = CODIGO_VENDEDOR | usuario logueado |
| TIPO_SESION | 3 |
| CALCULO, CANCELADO | 0 |
| TIPOOPERACION, PU, SUBTOTAL, IGV, NUMOP, ESPRODUCTO | NULL |

Prueba: `tests/Unit/LineasSalidaCompatibleTest.php` compara campo por campo con `salidas.xlsx` y con los asientos 7939 y 44942.

**Stock negativo:** el sistema anterior lo permite (`CONFIGURACION` SISTEMA / `PERMITIR_STOCK_NEGATIVO = SI`;
`salidas.xlsx` retira 4 unidades de un producto con stock 0). La web lee ese parámetro y hace lo mismo; si vale `NO`, rechaza la salida.

**Supuesto a confirmar:** no hay en la base ninguna entrada con glosa y documento. La entrada usa el mismo formato que la salida del Excel.
