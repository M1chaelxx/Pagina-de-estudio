# Conectar Mercado Pago (cobros con suscripción)

Sin estas claves el sitio funciona igual: la prueba gratis de 7 días anda, y en **Mi suscripción** los botones dicen
"Los pagos todavía no están habilitados".

> Los nombres de los menús de Mercado Pago cambian con el tiempo. Si algo no coincide, mira la guía oficial:
> [Suscripciones](https://www.mercadopago.com.ar/developers/es/docs/subscriptions/overview) ·
> [Cuentas de prueba](https://www.mercadopago.com.ar/developers/es/docs/your-integrations/test/accounts) ·
> [Webhooks](https://www.mercadopago.com.ar/developers/es/docs/your-integrations/notifications/webhooks).
>
> Las claves van **solo en tu `.env`**. Nunca las compartas ni les saques una captura sin taparlas.

## Cómo funciona
1. El alumno elige un plan en **Mi suscripción** y el sitio crea la suscripción en Mercado Pago.
2. Lo llevamos a Mercado Pago, donde autoriza el pago con su tarjeta. **Nosotros nunca vemos los datos de la tarjeta.**
3. Mercado Pago cobra cada mes (o año) solo, y le avisa a tu sitio (webhook) de cada cobro.
4. El acceso del alumno dura hasta la fecha pagada, más 2 días de gracia (`dias_de_gracia` en `config/estudio.php`).
5. Si el alumno cancela, conserva el acceso hasta esa fecha. Si fallan 3 cobros seguidos, Mercado Pago cancela la suscripción.

## 1. Tu cuenta y tu aplicación
1. Necesitas una cuenta de **Mercado Pago** (la tuya, como vendedor).
2. Entra a https://www.mercadopago.com.ar/developers/panel y crea una **aplicación** (producto: pagos online / suscripciones).

## 2. Probar primero con cuentas de prueba (sin dinero real)
1. En tu aplicación, entra a **Cuentas de prueba** y crea dos: una **Vendedora** y una **Compradora** (deben ser del mismo país: Argentina).
2. Usa las **credenciales de prueba** que indique la guía de Mercado Pago y copia el *Access Token* a tu `.env`:

```
MERCADOPAGO_ACCESS_TOKEN=pega-aquí-el-token-de-prueba
MERCADOPAGO_EMAIL_PRUEBA=correo-de-la-cuenta-compradora-de-prueba
```

   `MERCADOPAGO_EMAIL_PRUEBA` reemplaza el correo del alumno solo mientras pruebas. **Bórralo cuando pases a producción.**
3. Ejecuta `php artisan config:clear` y comprueba que las claves sirvan (no hace ningún cobro):

```
php artisan estudio:comprobar-mercadopago
```
4. Para pagar usa la **tarjeta de prueba** que figura en la guía oficial de tarjetas de prueba.

## 3. Los avisos (webhooks)
Los avisos le dicen a tu sitio que hubo un cobro, y necesitan una **dirección pública con https** (una dirección `.test` no sirve).
1. En el panel de Mercado Pago: **Webhooks → Configurar notificaciones**.
2. Dirección: `https://TU-DOMINIO/webhooks/mercadopago`.
3. Eventos: los de **Planes y suscripciones** (`subscription_preapproval` y `subscription_authorized_payment`).
4. Copia la **clave secreta** que te muestra y pégala en tu `.env`:

```
MERCADOPAGO_WEBHOOK_SECRET=pega-aquí-la-clave-secreta
```

**Mientras pruebas en tu computadora**, sin dirección pública, no llegan avisos. No pasa nada: al volver de pagar, el sitio
consulta el estado por su cuenta, y puedes sincronizar a mano:

```
php artisan estudio:sincronizar-suscripciones
```

(o con el botón **Sincronizar con Mercado Pago** dentro de cada suscripción en el panel).

## 4. Probar el recorrido completo
1. Crea una cuenta nueva (empieza con 7 días de prueba).
2. **Suscripción → Suscribirme con Mercado Pago**.
3. Paga con la cuenta y la tarjeta de prueba.
4. Al volver verás tu suscripción activa. En **Panel → Cobros** aparecen la suscripción y el pago.
5. Prueba **Cancelar suscripción**: debes conservar el acceso hasta la fecha pagada.

## 5. Pasar a producción
1. Cambia `MERCADOPAGO_ACCESS_TOKEN` por el token de **producción** y borra `MERCADOPAGO_EMAIL_PRUEBA`.
2. Configura la dirección real de los webhooks y su clave secreta.
3. `APP_URL` debe ser la dirección real, con https.
4. En el servidor, activa el programador de tareas (`php artisan schedule:run` cada minuto): cada hora revisa las suscripciones contra Mercado Pago, como red de seguridad si falla algún aviso.

## Precios
En **Panel → Cobros → Planes** editas nombre y precio. El cambio vale solo para las suscripciones nuevas: quien ya está
suscripto sigue pagando el precio con el que empezó.

## Acceso de cortesía y prueba
En **Panel → Usuarios → Editar** puedes cambiar *Prueba gratuita hasta* o dar *Acceso de cortesía hasta* a quien quieras.

## Si algo falla
| Síntoma | Qué revisar |
|---|---|
| "Los pagos todavía no están habilitados" | Falta `MERCADOPAGO_ACCESS_TOKEN` en el `.env`, o no ejecutaste `php artisan config:clear` |
| "No pudimos iniciar el pago" | Mira el final de `storage\logs\laravel.log`: ahí queda el motivo que devolvió Mercado Pago |
| Mercado Pago rechaza la dirección de retorno | Puede exigir una dirección pública con https. Usa un dominio real o un túnel temporal |
| Pagué pero sigue sin acceso | Ejecuta `php artisan estudio:sincronizar-suscripciones`, o usa el botón de sincronizar en el panel |
| Los avisos devuelven 401 | La clave secreta del `.env` no coincide con la del panel de Mercado Pago |
