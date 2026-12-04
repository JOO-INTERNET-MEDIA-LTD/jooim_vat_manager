# Verificación del número de IVA

Verificar los números de IVA a través de VIES y recalcular el IVA para compras comerciales transfronterizas elegibles.

JOObox VAT Manager es un módulo para PrestaShop 8.x y 9.x. Verifica los números de identificación del IVA a través de VIES y puede recalcular el total de los pedidos comerciales transfronterizos elegibles. En multitienda, cada tienda tiene sus propios perfiles y configuraciones de vendedor. El módulo requiere PHP 8.1 de 64 bits o posterior. Utilice una versión de PHP compatible con su versión de PrestaShop.

## Instalar el módulo PrestaShop

Descargue el ZIP de instalación y su suma de comprobación SHA-256 de los recursos de la versión de GitHub. Verifique la suma de verificación y cargue el ZIP de instalación a través del Administrador de módulos. Los archivos fuente automáticos de GitHub son para desarrolladores.

## Configurar VIES e IVA para pedidos comerciales de la UE

1. **Configuración · Almacenes de expedición**. En multitienda, primero seleccione la tienda. Abra Configuración, agregue un perfil de vendedor e ingrese el nombre comercial registrado. En los almacenes de despacho, agregue un almacén. Ingrese el país o región y el código postal de ese almacén.
2. **Guardar y verificar el NIF-IVA**. Utilice el número de identificación de IVA del vendedor emitido para el territorio del almacén. Si el almacén utiliza un registro separado, ingrese su número en la sección del almacén. Utilice Guardar y verificar el número de IVA. Cuando el perfil está listo, se puede seleccionar en la configuración del formulario de pedido. Renovar la verificación VIES cada 30 días.
3. **Pedidos de empresas de la UE**. Habilite la función para la tienda, seleccione el perfil del vendedor y el transportista de entrega activo, elija al menos un método de pago compatible y guarde. Este proceso de pedido utiliza productos físicos normales, un paquete y el formulario de pedido estándar de PrestaShop de varios pasos.

## Ejecute un pedido de prueba y revíselo en Back Office

En una tienda de prueba, ingrese la empresa compradora y su número de IVA confirmado por VIES en la dirección de facturación. Elija la entrega al territorio IVA del comprador fuera del territorio IVA del almacén y confirme el transportista configurado. En el paso de pago, compare el total recalculado con el pedido y la factura.

**revisión del IVA.** La lista de Pedidos muestra una columna de revisión de IVA para los pedidos en los que el módulo aplicó la exención. Abra el pedido para verificar los datos de la empresa, tanto los números de IVA como la entrega. Marque la revisión como completa cuando haya verificado la información. El pago y el cumplimiento mantienen sus propios estados.

## Rutas de IVA admitidas

El módulo cubre envíos comerciales elegibles desde un territorio admitido por el IVA de la UE a otro. También cubre los movimientos de mercancías elegibles entre la UE e Irlanda del Norte utilizando los números de IVA XI. Un vendedor con sede en el Reino Unido, Canadá o Noruega puede utilizar este flujo de trabajo cuando realiza envíos desde un almacén elegible con un registro de IVA verificado para ese territorio. Los pedidos nacionales y envíos directos desde Gran Bretaña (Inglaterra, Escocia y Gales), Canadá o Noruega siguen los impuestos configurados en PrestaShop. El IVA de importación y los procedimientos aduaneros requieren una configuración separada.

## Documentación y descargas

- [documentacion tecnica en ingles](README.md)
- [Cobertura y límites fiscales (inglés)](TAX_COVERAGE.md)
- [Lanzamientos de GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Informar un problema](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

La licencia requiere un enlace joobox.eu visible y en el que se puede hacer clic en el pie de página de la tienda.
