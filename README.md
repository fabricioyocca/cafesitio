# MANINA · cocina y café

Sitio de MANINA hecho con Laravel 13: una landing editorial (carta, novedades, galería, espacio, ubicación y newsletter)
y un panel de administración en español en `/admin`, hecho con Filament 5. El panel puede generar imágenes con IA si se configura.

## Requisitos

- PHP 8.3 o superior, con las extensiones `gd` (con soporte WebP), `pdo_sqlite`, `mbstring` y `intl`
- Composer 2
- Node.js 20 o superior, y npm

## Instalación

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # crea la base SQLite y carga contenido de ejemplo con las fotos actuales
php artisan storage:link        # publica storage/app/public en /storage
npm run build                   # o `composer run dev` para desarrollar con recarga en vivo
```

El seeder es idempotente: correrlo de nuevo no duplica contenido.

## Crear el administrador

```bash
php artisan make:admin-user
```

El comando pide en la consola el email, el nombre y la contraseña (mínimo 12 caracteres, con letras y números).
No hay credenciales escritas en el código. Si el email ya existe, el comando le da permisos de administrador a ese usuario.
Solo los usuarios con `is_admin` pueden entrar a `/admin`; el resto recibe un error 403.

## Uso del panel (`/admin`)

| Sección | Qué permite hacer |
|---|---|
| **Contenido › Secciones del sitio** | Editar los textos e imágenes del Hero, Identidad, El espacio, Redes, Ubicación y Footer. Las secciones son fijas: no se crean ni se borran. |
| **Contenido › Novedades** | Crear y editar novedades con imagen y fecha de publicación. Solo se muestran las que están marcadas como publicadas y cuya fecha ya pasó. |
| **Contenido › Galería** | Subir varias fotos a la vez, cambiar el orden arrastrando, editar descripciones y borrar fotos. |
| **Carta › Productos** | Productos con precio, categoría, imagen, destacado y activo. El orden se cambia arrastrando. |
| **Carta › Categorías** | Categorías de la carta, también ordenables. |
| **Restaurante › Mesas y QR** | Mesas con número y sector. Cada una tiene su propio QR para ver, imprimir o regenerar. También se imprime el QR general de la carta. |
| **Restaurante › Personal** | Usuarios del panel de pedidos y su rol. Los administradores no aparecen: se crean solo con el comando. |
| **Comunidad › Newsletter** | Lista de suscriptores y botón **Exportar CSV**. |
| **Configuración › Ajustes generales** | Logo, teléfono, WhatsApp (activa el botón «Reservar»), email, dirección, mapa, horarios y redes sociales. |

Imágenes:
- Se aceptan JPG, PNG o WebP de hasta 5 MB.
- Se convierten a WebP (máximo 1600 px) con una miniatura de 640 px.
- Se guardan en `storage/app/public`.
- Al reemplazar o borrar un registro, se eliminan también sus archivos.

Cada vez que se guarda algo en el panel se limpia la caché del sitio público, así que los cambios se ven en el momento.

### Carta y QR de las mesas

- `/carta` muestra solo la carta, sin el resto del sitio.
- El QR de cada mesa abre `/mesa/{token}`. El token es aleatorio, así que no se puede llegar a una mesa cambiando un número en la dirección.
- Al regenerar el QR de una mesa, el que estaba impreso deja de funcionar.
- Los QR usan la dirección desde la que entrás al panel. Imprimí los definitivos entrando desde el dominio final con HTTPS.

### Pedidos desde la mesa

1. El personal abre la mesa en `/pedidos`, sección **Mesas**, y obtiene un código de 4 números.
2. El cliente escanea el QR, ingresa su nombre y el código, personaliza los productos y envía el pedido.
3. Al cerrar la mesa, el código y las cuentas abiertas con él dejan de funcionar.

- Lo que se puede quitar y los extras de cada producto se cargan en **Carta › Productos**, sección *Personalización*.
- Cada celular tiene su propia cuenta privada, identificada por una clave secreta en una cookie. En la base solo se guarda su hash.
- Los precios se calculan siempre en el servidor. Cada pedido guarda una copia de lo pedido, así que cambiar la carta no altera los anteriores.
- Los límites de intentos del código y de cantidades están en `config/ordering.php`.

### Panel de pedidos (`/pedidos`)

| Rol | Qué puede hacer |
|---|---|
| **Cocina** | Ver los pedidos y pasarlos de *Nuevos* a *En preparación* y *Listos*, o volver un paso atrás. |
| **Mozo** | Abrir mesas, ver y renovar códigos, ver las cuentas, marcar como entregado y cancelar lo que la cocina no empezó. Cierra solo mesas que no deben nada. |
| **Caja** | Lo mismo que el mozo, y además cancela cualquier pedido sin entregar y sin pagar, registra y anula cobros, y cierra mesas con deuda explicando el motivo. |

- Los administradores pueden hacer todo.
- La pantalla se actualiza cada 5 segundos. El sonido se activa con un botón en cada dispositivo: a la cocina le avisa de los pedidos nuevos, y a mozo y caja de los que están listos.
- Los pedidos se marcan como demorados a los 15 minutos (`late_after_minutes` en `config/ordering.php`).
- Queda registrado quién hizo el último cambio de cada pedido, y quién abrió y cerró cada mesa.

**Cobros en caja**

- En **Mesas**, *Cobrar* permite elegir qué cuentas se pagan, el medio de pago y la propina. Se cobran solo los pedidos que se ven en ese momento: si entra otro, queda como deuda.
- Una mesa sin deuda aparece como *Pagada*. Para cerrar una con deuda hay que escribir el motivo.
- **Cobros** muestra lo cobrado en el día por medio de pago, las propinas y las mesas cerradas sin cobrar.
- Cada cobro tiene su **ticket** con el logo, el detalle y el total, pensado para papel de 80 mm. Es un comprobante interno, no una factura.
- Un cobro no se borra, se anula con un motivo, y solo mientras la mesa sigue abierta. Un pedido pagado no se puede cancelar sin anular antes su cobro.

### Pedidos para llevar (`/para-llevar`)

El cliente arma el pedido desde la web, sin código ni registro, y deja su nombre y teléfono. En **Productos**, el campo *Para llevar* define cómo se vende cada uno:

| Opción | Qué pasa |
| --- | --- |
| **Se prepara en el momento** (por defecto) | Se paga antes con Mercado Pago. Entra a la cocina recién cuando se confirma el pago. Se retira lo antes posible o a una hora elegida. |
| **Por encargo** | No se paga por adelantado. El local lo acepta o lo rechaza, y se cobra al retirar. |
| **No se vende para llevar** | No se ofrece en `/para-llevar`. |

- Si alguien mezcla las dos cosas, la compra se divide en dos pedidos: paga solo lo que se prepara en el momento.
- En `/pedidos`, la sección **Para llevar** muestra los encargos por confirmar y los próximos retiros. Mozo y caja aceptan, rechazan con un motivo y avisan por WhatsApp (el mensaje se abre escrito, lo envía una persona). Solo caja cobra. Cocina puede mirar, sin ver los teléfonos.
- Un pedido para llevar no se puede marcar como entregado sin estar pagado.
- La cocina ve los pedidos programados 30 minutos antes del retiro, y los encargos 24 horas antes.
- *Pausar pedidos* deja de tomar pedidos nuevos hasta volver a activarlos.
- Horarios de retiro, días cerrados, anticipación y límites se cambian en `config/ordering.php`, clave `takeaway`. No dependen del texto de horarios del sitio. El 25/12 y el 1/1 vienen cerrados.
- Cada compra tiene una página propia con un enlace secreto, fuera de los buscadores. Los carritos abandonados se borran a los 2 días (necesita el scheduler).
- Para cancelar algo ya pagado se devuelve el dinero desde Mercado Pago y se toca *Comprobar devolución* en **Cobros**: el cobro se anula y el pedido sale de la cocina.

### Pago con Mercado Pago

Desde *Mi pedido*, el cliente paga su cuenta o lo que falta de toda la mesa, con propina opcional, en la página de Mercado Pago (Checkout Pro). De los demás solo ve el total.

- Un pago se registra únicamente después de confirmarlo con la API de Mercado Pago: importe, moneda y referencia. Lo que diga la dirección de vuelta no cuenta.
- **Mesas** y **Cobros** consultan a Mercado Pago cada 5 segundos mientras alguien está pagando, y avisan en pantalla cuando entra el pago.
- Además, la confirmación llega por otros tres caminos, y repetirla no duplica el cobro: el aviso firmado (`POST /mercadopago/avisos`), la vuelta del cliente a su cuenta y `php artisan payments:check-online`, programado cada 5 minutos (necesita el scheduler de Laravel en marcha).
- Se paga en un solo pago, sin cuotas.
- Un pago iniciado vence a los 10 minutos. Mientras tanto, otra persona no puede empezar a pagar los mismos pedidos y caja ve un aviso.
- Si alguien paga algo que ya estaba cobrado, el cobro queda marcado con **Revisar** en **Cobros**. Las devoluciones se hacen desde Mercado Pago y el panel las refleja al recibir el aviso.
- La vuelta automática y los avisos necesitan que `APP_URL` sea una dirección pública con `https`. En una computadora local, el cliente tiene que volver a *Mi pedido* por sí mismo, y el pago se confirma ahí.

### Imágenes con IA

Los campos de imagen de productos, novedades, galería y secciones tienen el botón **Generar imagen con IA**. El flujo es:

1. Escribís una descripción.
2. Generás una vista previa.
3. Elegís **Aceptar**, **Regenerar** o **Descartar**.

Al aceptar, la imagen se guarda igual que una subida normal. Cada imagen generada se registra en `CREDITS.md`.

Para generar imágenes en lote:

```bash
php artisan imagenes:generar --simular             # muestra lo que haría, sin gastar créditos
php artisan imagenes:generar                       # completa las imágenes vacías: hero, productos, espacio y 4 fotos de galería
php artisan imagenes:generar --solo=productos --reemplazar
```

Sin clave de API, el botón queda desactivado con un aviso y el comando termina con un mensaje. El sitio funciona igual.

## Variables de entorno nuevas

| Variable | Valor por defecto | Descripción |
|---|---|---|
| `APP_LOCALE` | `es` | Idioma del sitio y del panel. |
| `APP_FAKER_LOCALE` | `es_AR` | Idioma de los datos de prueba. |
| `ORDERING_TIMEZONE` | `America/Argentina/Buenos_Aires` | Zona horaria del local. Define cuándo vuelve a empezar la numeración de los pedidos. |
| `MP_ACCESS_TOKEN` | vacío | Access Token de Mercado Pago. Vacío oculta el pago desde el celular. |
| `MP_WEBHOOK_SECRET` | vacío | Clave secreta de los Webhooks. Vacía, se rechazan todos los avisos. |
| `IMAGE_AI_DRIVER` | vacío | `openai` para usar la API de imágenes de OpenAI; `fake` dibuja degradados sin conexión, para pruebas. Vacío desactiva la función. |
| `IMAGE_AI_API_KEY` | vacío | Clave del servicio. Va solo en `.env`, nunca en el repositorio. |
| `IMAGE_AI_MODEL` | `gpt-image-2.6-flare` | Modelo de imágenes. |
| `IMAGE_AI_QUALITY` | `medium` | Calidad: `low`, `medium`, `high`, `auto`. |
| `IMAGE_AI_TIMEOUT` | `120` | Tiempo máximo de espera, en segundos. |

## Tests y calidad

```bash
php artisan test --compact
vendor/bin/pint --format agent
npm run build
```

Los tests cubren:
- El acceso al panel según el tipo de usuario.
- El CRUD de productos, novedades y galería.
- La conversión y el borrado de imágenes.
- Los ajustes y la exportación del newsletter.
- El newsletter público.
- La home con datos y sin datos.
- La carta independiente, las mesas y sus QR.
- Los pedidos desde la mesa: código, privacidad entre clientes, precios y numeración.
- El panel de pedidos: permisos por rol, tablero de cocina, mesas, cobros y personal.
- Los pedidos para llevar: horarios, pago previo, encargos y privacidad.
- El pago con Mercado Pago: importes, firma de los avisos, pagos repetidos y devoluciones. No usan la red.
- El SEO (sitemap y robots).
- La generación con IA, simulada sin red.

## Producción

- Configurá `APP_ENV=production` y `APP_URL` con el dominio real. `robots.txt` y `sitemap.xml` usan ese valor, y fuera de producción `robots.txt` bloquea a los buscadores.
- Corré `php artisan optimize` y `php artisan filament:optimize` después de cada deploy.
