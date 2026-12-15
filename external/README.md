# external/ — clientes de proveedores (supuestos)

Simulan los clientes PHP de **PayFlow** y **Mailer** que el spec da por existentes y que
no se pueden modificar. Sus docs (`docs/payflow.md`, `docs/mailer.md`) todavía no se
compartieron, así que el contrato es **supuesto** (D81, D89):

- Viven fuera de `App\` (namespaces `PayFlow\` y `Mailer\`), como un paquete de terceros.
- Solo `App\Infrastructure` los usa (arch test); dominio y aplicación usan puertos propios.
- Cuando lleguen los docs reales, se reemplaza esta carpeta y se ajustan los adapters
  `PayFlowPaymentGateway` y `MailerNotifier` y los fakes de `tests/Support/`.
