<?php

// Copy of the public, indexable pages (App\Support\Seo). Keep the three locales in the same shape.
return [
    'app_name' => 'TayonSign by Tayon',

    'nav' => [
        'home' => 'Firma electrónica gratis',
        'how' => 'Cómo funciona',
        'verify' => 'Verificar un documento',
        'legal' => '¿Tiene validez legal?',
        'real_estate' => 'Firma electrónica inmobiliaria',
        'contracts' => 'Firmar contratos en línea',
        'hr' => 'RR. HH. e incorporación',
        'small_business' => 'Para pequeñas empresas',
        'security' => 'Seguridad y confianza',
        'terms' => 'Términos del Servicio',
        'disclosure' => 'Aviso de firma electrónica',
    ],

    'meta' => [
        'home' => [
            'title' => 'Firma electrónica gratis: firmar PDF en línea | TayonSign',
            'description' => 'Firma PDF en línea gratis. Agrega firmantes, campos y orden de firma, envía por correo y recibe un PDF sellado con registro de auditoría. Sin cuenta.',
        ],
        'how' => [
            'title' => 'Cómo funciona TayonSign: firma, auditoría y sellado',
            'description' => 'Cómo TayonSign registra la intención, el consentimiento, la identidad y cada paso, y sella el PDF con un certificado y una marca de tiempo.',
        ],
        'verify' => [
            'title' => 'Verificar un documento firmado con su ID | TayonSign',
            'description' => 'Ingresa el ID de verificación de un documento de TayonSign para ver quién lo firmó, cuándo, y si tu copia coincide byte a byte con el original sellado.',
        ],
        'legal' => [
            'title' => '¿La firma electrónica tiene validez legal? ESIGN y UETA',
            'description' => 'Qué exigen la Ley ESIGN y la UETA de EE. UU., qué documentos suelen poder firmarse electrónicamente, cuáles no, y qué demuestra TayonSign y qué no.',
        ],
        'real_estate' => [
            'title' => 'Firma electrónica inmobiliaria: qué se puede firmar | TayonSign',
            'description' => 'Firma gratis contratos de compraventa, de corretaje, divulgaciones y anexos. Descubre cuándo la notarización, el registro o el prestamista exigen más.',
        ],
        'contracts' => [
            'title' => 'Firmar contratos en línea gratis: freelancers y agencias',
            'description' => 'Envía contratos, propuestas, NDA y declaraciones de trabajo para firma electrónica. Orden de firma, recordatorios, auditoría y PDF sellado, gratis.',
        ],
        'hr' => [
            'title' => 'Firma electrónica para RR. HH.: cartas de oferta y políticas',
            'description' => 'Recoge firmas en cartas de oferta, acuses de políticas y formularios de incorporación. Plantillas con roles, recordatorios y Certificado de Finalización.',
        ],
        'small_business' => [
            'title' => 'Firma electrónica gratis para pymes, sin límite mensual',
            'description' => 'Firma electrónica gratis para documentos de negocio: cotizaciones, acuerdos, formularios de consentimiento y más. Plantillas, varios firmantes y Tayon CRM.',
        ],
        'security' => [
            'title' => 'Seguridad: cifrado, registro de auditoría y sellado | TayonSign',
            'description' => 'Cómo protege TayonSign tus documentos: cifrado en tránsito y en reposo, auditoría encadenada, sellos PAdES, marcas de tiempo y copias de seguridad.',
        ],
        'terms' => [
            'title' => 'Términos del Servicio de TayonSign: qué hace y qué demuestra',
            'description' => 'Los términos de uso de TayonSign: qué demuestra y qué no un documento completado, tus responsabilidades, uso aceptable, conservación y eliminación.',
        ],
        'disclosure' => [
            'title' => 'Aviso sobre Registros y Firmas Electrónicas | TayonSign',
            'description' => 'El aviso que cada firmante lee antes de aceptar registros y firmas electrónicas: copias en papel, retiro del consentimiento y requisitos del sistema.',
        ],
    ],

    'features_list' => [
        'Sube un PDF y envíalo para firmar por correo',
        'Campos de firma, iniciales, fecha, texto, casilla, nombre, correo, empresa, lista desplegable y opción',
        'Varios firmantes, en un orden fijo o todos a la vez, más destinatarios en copia',
        'Código de acceso de un solo uso por correo, opcional para cada firmante',
        'Firmas escritas, dibujadas o subidas como imagen',
        'Recordatorios automáticos y fechas de vencimiento',
        'Registro de auditoría de solo anexado y encadenado con hashes de cada paso',
        'Certificado de Finalización anexado al PDF firmado',
        'PDF sellado con un certificado de documentos y una marca de tiempo confiable RFC 3161',
        'ID de verificación y página pública de verificación para cada documento completado',
        'Plantillas con roles y campos (cuenta gratuita)',
        'Integración con Tayon CRM: elige contactos y documentos y guarda allí los PDF firmados',
        'Gratis, sin cuota mensual de documentos y sin cuenta para enviar o firmar',
        'Disponible en inglés, portugués y español',
    ],

    'lang_offer' => 'Esta página también está disponible en español',

    'common' => [
        'try' => 'Sube un PDF',
        'related' => 'Más información',
        'faq_title' => 'Preguntas frecuentes',
        'read_legal' => 'Qué exigen ESIGN y UETA',
        'verify_cta' => 'Verificar un documento',
        'tayon_cta' => 'Conoce Tayon CRM',
        'disclaimer' => 'Firmas electrónicas con reconocimiento legal para documentos de negocio cotidianos. TayonSign no es un despacho de abogados y no ofrece asesoría legal; que un documento concreto pueda firmarse electrónicamente depende de su tipo y de la ley aplicable.',
    ],

    'home' => [
        'h1' => 'Firma electrónica gratis',
        'lead' => 'Firmas electrónicas con reconocimiento legal para documentos de negocio cotidianos. Sube un PDF, agrega firmantes y campos, y recibe una copia firmada, sellada y verificable. Sin necesidad de cuenta.',
        'how_title' => 'Cómo firmar un PDF en línea',
        'steps' => [
            ['t' => 'Sube tu PDF', 'd' => 'Suelta uno o más PDF. Se revisan, se cifran y se guardan de forma privada. No se comparte nada hasta que lo envíes.'],
            ['t' => 'Agrega firmantes y campos', 'd' => 'Agrega a las personas que firman, en orden o todas a la vez, y coloca campos de firma, iniciales, fecha, texto, casilla y opción para cada una.'],
            ['t' => 'Envía y haz seguimiento', 'd' => 'Cada firmante recibe un enlace personal por correo (y un código de acceso opcional). Ves cuándo abren y firman, y los recordatorios se envían automáticamente.'],
            ['t' => 'Descarga el PDF sellado', 'd' => 'Cuando todos firman, el PDF se sella y recibe una marca de tiempo junto con un Certificado de Finalización. Todos reciben una copia y un enlace de verificación.'],
        ],
        'features_title' => 'Todo lo que necesita una firma, gratis',
        'features' => [
            ['i' => 'mdi-account-multiple-outline', 't' => 'Varios firmantes, en cualquier orden', 'd' => 'Firma secuencial o en paralelo, destinatarios en copia y un estado claro para cada persona.'],
            ['i' => 'mdi-draw', 't' => 'Todos los campos que necesitas', 'd' => 'Campos de firma, iniciales, fecha de firma, texto, casilla, nombre, correo, empresa, lista desplegable y opción.'],
            ['i' => 'mdi-bell-ring-outline', 't' => 'Recordatorios y vencimiento', 'd' => 'Recordatorios automáticos y amables hasta que las personas firmen, y una fecha de vencimiento para cada solicitud.'],
            ['i' => 'mdi-timeline-clock-outline', 't' => 'Registro de auditoría', 'd' => 'Cada visualización, consentimiento, firma y descarga se registra con hora, IP y dispositivo, en un registro de solo anexado y encadenado con hashes.'],
            ['i' => 'mdi-file-certificate-outline', 't' => 'Certificado de Finalización', 'd' => 'Un resumen de quién firmó qué, cuándo y cómo, anexado al PDF firmado y disponible por separado.'],
            ['i' => 'mdi-content-save-outline', 't' => 'Plantillas', 'd' => 'Guarda los documentos que envías seguido con roles y campos, y reutilízalos en segundos (cuenta gratuita).'],
        ],
        'trust_title' => 'Cada documento completado se puede verificar',
        'trust_text' => 'Cada PDF firmado lleva un ID de verificación único y un enlace como sign.tayon.app/verify/7K3M9QX2HT. Cualquier persona con el documento puede comprobar que fue emitido por TayonSign, que coincide con el original sellado (SHA-256), cuándo se firmó y que su registro de auditoría está íntegro. Esto sigue funcionando mucho después de terminada la firma.',
        'legal_title' => 'Diseñado para la Ley ESIGN y la UETA de EE. UU.',
        'legal_text' => 'Los firmantes ven un aviso claro y aceptan firmar electrónicamente, muestran su intención con un paso explícito de Finalizar y reciben una copia fiel que pueden conservar. TayonSign registra la transacción completa. No afirmamos que todo documento sea exigible automáticamente: algunos documentos, como los que requieren notarización, tienen requisitos adicionales.',
        'tayon_title' => 'Funciona con Tayon CRM',
        'tayon_text' => 'Los clientes de Tayon pueden elegir firmantes y documentos directamente desde sus contactos, y cada PDF firmado y su certificado se guardan en la ficha del contacto, con una nota, una etiqueta y un evento de automatización.',
        'cta_title' => '¿Listo para firmar?',
        'cta_text' => 'Sube un PDF y envíalo en menos de un minuto. Gratis y sin límite mensual de documentos.',
        'faq' => [
            ['q' => '¿TayonSign es realmente gratis?', 'a' => 'Sí. El envío, la firma, el registro de auditoría, el certificado y la verificación son gratis, sin cuota mensual de documentos. Los límites existen solo para frenar el spam y el abuso automatizado.'],
            ['q' => '¿Mis firmantes o yo necesitamos una cuenta?', 'a' => 'No. Los firmantes nunca necesitan cuenta. Los remitentes pueden confirmar su correo con un código de un solo uso y enviar de inmediato; una cuenta gratuita agrega plantillas y guarda los documentos en cualquier dispositivo.'],
            ['q' => '¿La firma electrónica tiene validez legal?', 'a' => 'En EE. UU., la Ley ESIGN y la UETA dan a las firmas y registros electrónicos el mismo efecto legal que el papel y la tinta para la mayoría de los documentos de negocio. Algunos documentos, como los testamentos o los que requieren notarización, tienen otras reglas. Consulta nuestra página sobre ESIGN y UETA.'],
            ['q' => '¿Cómo demuestran los firmantes quiénes son?', 'a' => 'Cada firmante recibe un enlace único en su dirección de correo. Para mayor seguridad, también puedes exigir un código de acceso de un solo uso enviado a ese correo antes de que puedan abrir el documento. Ambos quedan en el registro de auditoría.'],
            ['q' => '¿Cómo puede alguien comprobar un documento firmado más adelante?', 'a' => 'Cada documento completado tiene un ID y un enlace de verificación. La página de verificación muestra quién firmó y cuándo, y permite a cualquiera comprobar, en su navegador, que su copia es idéntica al original sellado.'],
            ['q' => '¿Quién puede ver mis documentos?', 'a' => 'Solo tú y las personas a quienes se los envías. Los archivos se cifran en reposo, los enlaces son personales y el personal de TayonSign solo puede abrir un documento en una investigación de abuso o a petición tuya, lo que queda en su registro de auditoría.'],
        ],
    ],

    'pages' => [
        'how' => [
            'h1' => 'Cómo funciona TayonSign',
            'intro' => 'De la subida a un PDF sellado y verificable: qué ocurre en cada paso, qué se registra y por qué.',
            'sections' => [
                ['h' => '1. Tu documento se revisa y se cifra', 'p' => [
                    'Cuando subes un PDF, comprobamos que sea un PDF válido y sin cifrar, lo reescribimos en una forma limpia (los campos de formulario y las anotaciones se integran en la página para que lo que ven los firmantes no pueda cambiar) y calculamos su huella SHA-256. Luego el archivo se cifra con su propia clave y se guarda de forma privada.',
                ]],
                ['h' => '2. Eliges quién firma y en qué orden', 'p' => [
                    'Agrega firmantes y destinatarios en copia. En orden significa que cada firmante recibe el correo cuando firma el anterior; todos a la vez envía el correo a todos juntos. Antes de enviar, se revisan las direcciones para detectar errores de escritura y servicios de correo temporal.',
                    'Para cada firmante puedes exigir un código de acceso de un solo uso, enviado a su correo, antes de que pueda abrir el documento.',
                ]],
                ['h' => '3. Los firmantes dan su consentimiento y firman con una intención clara', 'p' => [
                    'Antes de ver los campos, cada firmante lee el Aviso sobre Registros y Firmas Electrónicas y acepta usar registros y firmas electrónicas. Puede rechazar o pedirle al remitente una versión en papel.',
                    'Adopta una firma (escrita, dibujada o subida), completa sus campos y selecciona Finalizar, tras una confirmación que indica que está firmando electrónicamente. Cada uno de estos pasos se registra con la hora, la dirección IP y el dispositivo.',
                ]],
                ['h' => '4. Un registro de auditoría de solo anexado y encadenado con hashes', 'p' => [
                    'Cada evento (enviado, abierto, código verificado, consentimiento, firma adoptada, firmado, rechazado, descargado) se escribe en un registro de solo anexado. Cada entrada incluye el hash SHA-256 de la anterior, por lo que eliminar, editar o reordenar cualquier entrada rompe la cadena. La propia base de datos rechaza modificaciones y eliminaciones de estos registros, y se guarda por separado un resumen diario de todos los eventos.',
                ]],
                ['h' => '5. El PDF completado se sella y recibe una marca de tiempo', 'p' => [
                    'Cuando el último firmante termina, los valores de los campos se estampan en las páginas, se agrega a cada página un pie con el ID de verificación y se anexa el Certificado de Finalización. Luego el PDF se sella con el certificado de sellado de documentos de TayonSign (PAdES) y una marca de tiempo RFC 3161 de una autoridad de sellado de tiempo independiente. Cualquier cambio posterior en el archivo es detectable.',
                ]],
                ['h' => '6. Copias, verificación y conservación', 'p' => [
                    'Todos reciben un enlace de descarga seguro y con vencimiento. La página de verificación queda disponible de forma permanente, aunque el propietario elimine los archivos después: conservamos el registro de hashes y el registro de auditoría para que las copias siempre se puedan comprobar.',
                ]],
            ],
            'faq' => [
                ['q' => '¿Qué contiene el Certificado de Finalización?', 'a' => 'El nombre y los hashes del documento, el ID de verificación, el remitente, el correo de cada firmante, la verificación de identidad, la hora del consentimiento, la hora de la firma, la dirección IP y la firma, y el historial completo de eventos.'],
                ['q' => '¿Por qué mi lector de PDF dice que la firma es de una autoridad desconocida?', 'a' => 'El sello se crea con el certificado de sellado de documentos propio de TayonSign. La firma es válida y demuestra que el documento no cambió; los lectores muestran al emisor como desconocido hasta que confíes en nuestro certificado, que puedes descargar desde la página de Seguridad.'],
                ['q' => '¿Puede un firmante modificar el documento?', 'a' => 'No. Los firmantes solo pueden completar los campos que se les asignaron. El documento que ven es fijo y su huella se registra cuando lo abren y cuando firman.'],
            ],
        ],

        'verify' => [
            'h1' => 'Verificar un documento firmado',
            'intro' => 'Cada documento completado con TayonSign tiene un ID de verificación de 10 caracteres, impreso en el pie de cada página y en su Certificado de Finalización. Ingrésalo para ver el registro de firma y comprobar tu copia.',
            'label' => 'ID de verificación',
            'button' => 'Verificar',
            'hint' => 'Ejemplo: 7K3M9QX2HT. Letras y números, sin espacios. O escanea el código QR del certificado.',
            'sections' => [
                ['h' => 'Qué puedes comprobar', 'list' => [
                    'Si el documento fue emitido por TayonSign.',
                    'Si tu archivo coincide byte a byte con el documento completado (SHA-256). La comprobación se hace en tu navegador; tu archivo nunca se sube.',
                    'Quién firmó (nombres y correos parcialmente ocultos) y cuándo.',
                    'Si el registro de firma y su registro de auditoría encadenado con hashes están íntegros.',
                    'Si el Certificado de Finalización que tienes es auténtico.',
                ]],
                ['h' => 'Qué significa una coincidencia, y qué no', 'p' => [
                    'Una coincidencia significa que tu archivo es exactamente el documento sellado que produjo TayonSign cuando terminó el último firmante, y que su registro no fue alterado. Por sí sola, no demuestra la identidad legal de una persona más allá del control de su dirección de correo, ni que el documento sea exigible para su propósito.',
                ]],
            ],
            'faq' => [
                ['q' => 'Mi archivo no coincide. ¿Es falso?', 'a' => 'No necesariamente, pero no es el archivo firmado original. Cualquier cambio, como volver a guardarlo, imprimirlo como PDF o agregar comentarios, cambia la huella. Pide al remitente o a un firmante el PDF que recibió de TayonSign.'],
                ['q' => '¿Puedo verificar un documento cuyos archivos se eliminaron?', 'a' => 'Sí. Cuando un propietario elimina un documento, conservamos el registro de hashes y el registro de auditoría, así que las copias se pueden seguir comprobando.'],
            ],
        ],

        'legal' => [
            'h1' => '¿La firma electrónica tiene validez legal?',
            'intro' => 'En Estados Unidos, sí para la mayoría de los documentos de negocio cotidianos, según la Ley federal ESIGN y la Ley Uniforme de Transacciones Electrónicas (UETA). Aquí explicamos qué exigen estas leyes, cómo cumple TayonSign esos requisitos y dónde están los límites.',
            'updated' => 'Esta página es información general, no asesoría legal. Última revisión: noviembre de 2026.',
            'sections' => [
                ['h' => 'Las dos leyes', 'p' => [
                    'La Ley de Firmas Electrónicas en el Comercio Global y Nacional (ESIGN, 15 U.S.C. § 7001 y siguientes) establece que no se puede negar efecto legal a una firma, contrato o registro solo porque sea electrónico. La UETA, adoptada por casi todos los estados (Nueva York tiene su propia ley similar), dice lo mismo a nivel estatal y fija reglas sobre cuándo los registros electrónicos cumplen los requisitos de forma escrita.',
                ]],
                ['h' => 'Qué exigen las leyes y cómo lo respalda TayonSign', 'list' => [
                    'Intención de firmar: los firmantes adoptan una firma y seleccionan Finalizar tras una confirmación que indica que están firmando electrónicamente.',
                    'Acuerdo para realizar transacciones electrónicamente: antes de firmar, cada firmante acepta usar registros y firmas electrónicas, y puede rechazarlo.',
                    'Aviso y consentimiento (para consumidores): los firmantes leen un aviso sobre copias en papel, retiro del consentimiento y requisitos del sistema; se registra la versión que vieron.',
                    'Asociación de la firma con el registro: las firmas se colocan en el documento y el PDF sellado las vincula a su contenido exacto.',
                    'Conservación y reproducción fiel: todos reciben una copia; el PDF sellado y el certificado se pueden descargar, exportar y verificar más adelante.',
                    'Evidencia de la transacción: un registro de auditoría de solo anexado y encadenado con hashes y un Certificado de Finalización registran cada paso.',
                ]],
                ['h' => 'Documentos que normalmente se pueden firmar electrónicamente', 'list' => [
                    'Contratos de venta, servicios, consultoría y trabajo freelance, declaraciones de trabajo y NDA.',
                    'Cartas de oferta, acuses de recibo de políticas y la mayoría de los formularios de incorporación.',
                    'Órdenes de compra, cotizaciones, aprobaciones de facturas y acuerdos con proveedores.',
                    'Muchos documentos inmobiliarios, como contratos de compraventa, contratos de corretaje, arrendamientos, divulgaciones y anexos.',
                    'Formularios de consentimiento, autorización y renuncia.',
                ]],
                ['h' => 'Documentos con reglas distintas', 'p' => [
                    'ESIGN y UETA no lo cubren todo. Las excepciones habituales incluyen testamentos, codicilos y fideicomisos testamentarios; adopciones, divorcios y otros asuntos de derecho de familia; órdenes judiciales y documentos judiciales oficiales; ciertos avisos, como cortes de servicios públicos, ejecuciones hipotecarias, desalojos o cancelaciones de seguros de salud y de vida; avisos de retiro de productos; y documentos que deben acompañar a materiales peligrosos. Los documentos que deben notarizarse necesitan un proceso de notarización, y algunas agencias gubernamentales y oficinas de registro fijan sus propios requisitos.',
                ]],
                ['h' => 'Qué demuestra TayonSign, y qué no', 'p' => [
                    'TayonSign demuestra que la persona que controlaba la dirección de correo de cada firmante (y, si se exigía, ingresó el código de un solo uso enviado a ella) aceptó firmar electrónicamente y firmó exactamente el documento registrado, en la hora registrada, y que el documento no ha cambiado desde entonces.',
                    'No verifica identificaciones oficiales, no ofrece asesoría legal, no notariza documentos ni garantiza que un documento concreto sea exigible. Eso depende del documento, de las partes y de la ley aplicable. Si tienes dudas, consulta a un abogado.',
                ]],
            ],
            'faq' => [
                ['q' => '¿Una firma escrita es tan válida como una dibujada?', 'a' => 'Según ESIGN y UETA, lo que importa es la intención de firmar y su asociación con el registro, no el aspecto de la marca. Las firmas escritas, dibujadas y subidas se registran de la misma manera.'],
                ['q' => '¿La firma electrónica funciona fuera de EE. UU.?', 'a' => 'Muchos países reconocen la firma electrónica (por ejemplo, con eIDAS en la UE o la MP 2.200-2 en Brasil), pero las reglas y los niveles varían. TayonSign ofrece firmas electrónicas simples con un sólido registro de auditoría; revisa los requisitos locales para tu documento.'],
                ['q' => '¿Puedo usar TayonSign para contratos con consumidores?', 'a' => 'Sí. Cuando los registros van dirigidos a consumidores, ESIGN exige un aviso y un consentimiento afirmativo antes de la entrega electrónica. TayonSign muestra su aviso a cada firmante y registra su consentimiento. Tú sigues siendo responsable de cualquier aviso adicional que exija tu sector.'],
            ],
        ],

        'real_estate' => [
            'h1' => 'Firma electrónica para bienes raíces',
            'intro' => 'Consigue que compradores, vendedores y agentes firmen contratos de compraventa, contratos de corretaje, divulgaciones y anexos desde cualquier dispositivo, gratis, con orden de firma, recordatorios y un PDF sellado y verificable.',
            'steps_title' => 'Firmar un documento inmobiliario en línea',
            'steps' => [
                ['t' => 'Sube el contrato', 'd' => 'Sube el contrato de compraventa, el anexo o la divulgación en PDF, directamente desde tu software de formularios o desde Tayon CRM.'],
                ['t' => 'Agrega compradores, vendedores y agentes', 'd' => 'Define el orden, por ejemplo primero los compradores, luego los vendedores y después el agente del vendedor, y agrega destinatarios en copia, como el coordinador de la transacción.'],
                ['t' => 'Coloca iniciales en cada página', 'd' => 'Agrega iniciales, firmas, fechas y casillas donde cada parte las necesite. Guárdalo como plantilla para reutilizarlo en la próxima operación.'],
                ['t' => 'Cierra el ciclo', 'd' => 'Todos reciben el PDF sellado y el Certificado de Finalización, y cualquiera puede verificarlo después con su ID de verificación.'],
            ],
            'body_title' => 'Operaciones más rápidas, menos traslados',
            'body' => [
                'El sector inmobiliario funciona con papeleo y plazos ajustados. TayonSign permite que cada parte revise y firme desde su teléfono, registra exactamente cuándo cada persona abrió y firmó, y recuerda a quienes aún no han firmado, para que las ofertas y contraofertas sigan avanzando.',
                'Como cada documento completado lleva un ID de verificación y una huella SHA-256, corredores, coordinadores y abogados pueden confirmar que están viendo la versión final firmada y no un borrador anterior.',
            ],
            'notes_title' => 'Conoce los límites de la firma electrónica',
            'notes' => [
                'Los contratos de compraventa estándar y muchos documentos de la transacción (contratos de corretaje, arrendamientos, divulgaciones, anexos) generalmente se pueden firmar electrónicamente.',
                'Los documentos que requieren notarización, como muchas escrituras y algunas declaraciones juradas, necesitan un proceso de notarización adecuado (por ejemplo, en persona o mediante notarización remota en línea autorizada por el estado). Una firma electrónica simple no es una notarización.',
                'Algunas oficinas de registro de los condados y ciertos tipos de transacción tienen requisitos adicionales para los documentos que aceptan.',
                'Una firma electrónica simple no es necesariamente suficiente para todos los documentos de hipoteca, escritura o cierre. Los prestamistas, las compañías de títulos y los agentes de cierre pueden exigir sus propias plataformas o firma en tinta.',
                'Revisa las políticas de tu correduría, las reglas de tu estado y los requisitos del prestamista y de la compañía de títulos para cada transacción.',
            ],
            'faq' => [
                ['q' => '¿Compradores y vendedores pueden firmar desde el teléfono?', 'a' => 'Sí. La página de firma funciona en cualquier teléfono, tableta o computadora moderna, sin app y sin cuenta.'],
                ['q' => '¿Puedo exigir iniciales en cada página?', 'a' => 'Sí. Coloca un campo de iniciales en cada página para cada parte; los firmantes adoptan sus iniciales una vez y las aplican con un toque.'],
                ['q' => '¿TayonSign puede notarizar una escritura?', 'a' => 'No. TayonSign ofrece firmas electrónicas, no notarización. Los documentos que deben notarizarse necesitan un notario, en persona o mediante un servicio de notarización remota en línea autorizado por el estado.'],
            ],
        ],

        'contracts' => [
            'h1' => 'Firmar contratos en línea gratis',
            'intro' => 'Envía contratos, propuestas, NDA y declaraciones de trabajo para firma electrónica en un minuto. Tu cliente firma desde cualquier dispositivo y ambos reciben un PDF sellado con un registro de auditoría completo.',
            'steps_title' => 'Enviar un contrato para firmar',
            'steps' => [
                ['t' => 'Sube el contrato', 'd' => 'Exporta tu contrato o propuesta como PDF y suéltalo aquí.'],
                ['t' => 'Agrega a tu cliente y a ti', 'd' => 'Agrega al cliente, elige “Yo también firmo” para contrafirmar y define quién firma primero.'],
                ['t' => 'Coloca los campos', 'd' => 'Agrega campos de firma, fecha, nombre y empresa, más campos de texto para lo que deba completar el cliente.'],
                ['t' => 'Cobra antes', 'd' => 'Los recordatorios se envían automáticamente y el PDF firmado llega a todos en cuanto se completa la última firma.'],
            ],
            'body_title' => 'Profesional, sin el precio',
            'body' => [
                'Los freelancers y las agencias pequeñas no deberían necesitar una suscripción mensual para firmar un contrato. TayonSign te da orden de firma, recordatorios, registro de auditoría y Certificado de Finalización gratis, sin límite mensual de documentos.',
                'Guarda tu contrato estándar como plantilla con roles como Cliente y Agencia, y cada nuevo acuerdo te tomará segundos.',
            ],
            'faq' => [
                ['q' => '¿Puedo contrafirmar el contrato?', 'a' => 'Sí. Agrégate como firmante, antes o después del cliente, y coloca tus propios campos.'],
                ['q' => '¿El cliente puede firmar sin cuenta?', 'a' => 'Sí. Los firmantes nunca necesitan cuenta; abren el enlace que reciben por correo.'],
            ],
        ],

        'hr' => [
            'h1' => 'Firma electrónica para RR. HH. e incorporación',
            'intro' => 'Cartas de oferta, acuses de recibo de políticas, manuales y formularios de incorporación, firmados desde cualquier dispositivo y archivados con un registro de auditoría completo.',
            'steps_title' => 'Incorporar a una nueva persona',
            'steps' => [
                ['t' => 'Usa una plantilla', 'd' => 'Guarda la carta de oferta o la política con roles como Empleado y Responsable de RR. HH.'],
                ['t' => 'Completa las personas', 'd' => 'Ingresa a la nueva persona y a quien aprueba; haz que el empleado firme primero.'],
                ['t' => 'Agrega un código de acceso', 'd' => 'Opcionalmente, exige un código de un solo uso enviado al correo del empleado antes de que abra el documento.'],
                ['t' => 'Conserva el registro', 'd' => 'El PDF sellado y el certificado quedan listos para archivar y se pueden exportar en cualquier momento.'],
            ],
            'body_title' => 'Acuses de recibo coherentes y trazables',
            'body' => [
                'Cuando una política cambia, necesitas saber quién la aceptó y cuándo. TayonSign registra cada visualización, consentimiento y firma con hora y dispositivo, y el Certificado de Finalización lo resume en una página.',
                'Algunos documentos laborales, como ciertos formularios gubernamentales, pueden tener sus propias reglas de firma. Revisa los requisitos de cada formulario.',
            ],
            'faq' => [
                ['q' => '¿Los empleados pueden firmar desde el teléfono?', 'a' => 'Sí. La página de firma funciona en teléfonos, tabletas y computadoras.'],
                ['q' => '¿Puedo exportar todos los documentos firmados?', 'a' => 'Sí. Con una cuenta gratuita puedes exportar todos los documentos, certificados y registros de auditoría en un archivo ZIP.'],
            ],
        ],

        'small_business' => [
            'h1' => 'Firma electrónica gratis para pequeñas empresas',
            'intro' => 'Cotizaciones, contratos de servicios, formularios de consentimiento, contratos con proveedores: firma gratis los documentos de negocio cotidianos, sin límite mensual de documentos.',
            'steps_title' => 'Conseguir la firma de un documento',
            'steps' => [
                ['t' => 'Sube', 'd' => 'Suelta el PDF que normalmente imprimirías y firmarías.'],
                ['t' => 'Agrega firmantes', 'd' => 'Agrega clientes, socios o proveedores, desde cero o desde Tayon CRM.'],
                ['t' => 'Envía', 'd' => 'Cada firmante recibe un enlace personal; los recordatorios hacen el seguimiento por ti.'],
                ['t' => 'Listo', 'd' => 'Todos reciben el PDF sellado; puedes encontrarlo y verificarlo en cualquier momento.'],
            ],
            'body_title' => 'Gratis, sin la trampa de siempre',
            'body' => [
                'No hay cuota mensual de documentos ni funciones reservadas a un plan. Los límites existen solo para frenar el spam y el abuso automatizado, así que el uso normal de un negocio nunca se bloquea.',
                'TayonSign está hecho por Tayon, el CRM todo en uno para pequeñas empresas. Si usas Tayon, los documentos firmados se guardan automáticamente en tus contactos.',
            ],
            'faq' => [
                ['q' => '¿Dónde está la trampa?', 'a' => 'No hay ninguna en la firma. TayonSign da a conocer Tayon, nuestro CRM, que es un producto de pago, entre las pequeñas empresas. Nunca necesitas Tayon para usar TayonSign.'],
                ['q' => '¿Hay un límite de documentos?', 'a' => 'No hay cuota mensual. Los límites de frecuencia solo se aplican a ráfagas que parecen spam o abuso automatizado.'],
            ],
        ],

        'security' => [
            'h1' => 'Seguridad y confianza',
            'intro' => 'Cómo TayonSign protege tus documentos y hace verificable cada firma completada.',
            'sections' => [
                ['h' => 'Cifrado', 'p' => [
                    'Todo el tráfico usa HTTPS (TLS). Cada archivo guardado (documentos, firmas, PDF completados y certificados) se cifra en reposo con su propia clave aleatoria (XChaCha20-Poly1305), y esas claves se cifran con una clave maestra que se guarda separada de la aplicación y de la base de datos.',
                ]],
                ['h' => 'Acceso estricto', 'p' => [
                    'Los documentos solo son visibles para su propietario y para las personas a quienes se enviaron. Los enlaces de firma son personales y se guardan solo como hashes; los enlaces de descarga vencen. El personal de TayonSign solo ve metadatos: abrir un documento requiere un motivo registrado, se usa solo en investigaciones de abuso o a petición del propietario, y aparece en el registro de auditoría de ese documento.',
                ]],
                ['h' => 'Integridad de la auditoría', 'p' => [
                    'Los registros de auditoría son de solo anexado: la base de datos rechaza cualquier modificación o eliminación, y cada registro incluye el hash SHA-256 del anterior, así que cualquier manipulación rompe la cadena y se detecta en la página de verificación. Un resumen diario de todos los eventos se guarda por separado y se incluye en las copias de seguridad.',
                ]],
                ['h' => 'Sellado y hora confiable', 'p' => [
                    'Los PDF completados se sellan con el certificado de sellado de documentos de TayonSign (PAdES) y una marca de tiempo RFC 3161 de una autoridad de sellado de tiempo independiente, por lo que la hora de la firma no depende solo de los relojes de nuestros servidores. Los lectores de PDF muestran el sello en su panel de firmas; para ver a TayonSign como emisor de confianza, agrega nuestro certificado de CA a tu lector.',
                ]],
                ['h' => 'Tus documentos son tuyos', 'p' => [
                    'Puedes descargar cualquier documento en cualquier momento y exportarlo todo en un ZIP. Eliminar siempre es tu decisión, se avisa a todos los involucrados, y el registro de hashes y el registro de auditoría se conservan para que las copias sigan siendo verificables.',
                ]],
                ['h' => 'Fiabilidad y copias de seguridad', 'p' => [
                    'Las bases de datos, los archivos cifrados y las claves se respaldan cada noche en una ubicación externa, separada y cifrada, con pruebas de restauración automáticas periódicas y un procedimiento de recuperación documentado. Los borradores sin uso y las solicitudes canceladas solo se eliminan tras un aviso por correo; los documentos completados nunca se eliminan automáticamente.',
                ]],
                ['h' => 'Protección contra abusos', 'p' => [
                    'Los remitentes confirman su correo, las verificaciones antibots protegen el registro y el envío (nunca la firma), se revisan las direcciones en busca de errores de escritura y servicios de correo temporal, y las ráfagas inusuales de nuevos destinatarios o los mensajes que parecen phishing se retienen para revisión humana. Cada correo incluye un enlace para denunciar abusos.',
                ]],
            ],
            'faq' => [
                ['q' => '¿Usan mis documentos para algo más?', 'a' => 'No. Los documentos se usan solo para prestar el servicio de firma. No se leen, no se analizan ni se usan para entrenar nada.'],
                ['q' => '¿Dónde se guardan los datos?', 'a' => 'En servidores operados para Tayon, con copias de seguridad cifradas guardadas fuera del sitio con otro proveedor.'],
            ],
        ],

        'terms' => [
            'h1' => 'Términos del Servicio de TayonSign',
            'intro' => 'Estos términos se aplican a TayonSign junto con los Términos de Uso y la Política de Privacidad de Tayon. En caso de conflicto respecto a TayonSign, prevalecen estos términos.',
            'updated' => 'Última actualización: 20 de noviembre de 2026.',
            'sections' => [
                ['h' => 'El servicio', 'p' => [
                    'TayonSign te permite enviar documentos PDF para firma electrónica, firmar documentos que te envían y verificar documentos completados. Se ofrece de forma gratuita, tal cual, sin compromiso de nivel de servicio. Podemos cambiar o discontinuar funciones con aviso previo; nunca eliminaremos documentos completados sin aviso.',
                ]],
                ['h' => 'Qué demuestra un documento completado', 'list' => [
                    'Que la dirección de correo de cada firmante recibió un enlace de firma único y, cuando se exigía, un código de un solo uso que se ingresó correctamente.',
                    'Que la persona que usó ese enlace aceptó usar registros y firmas electrónicas, vio la versión registrada del aviso y firmó con un paso explícito de Finalizar.',
                    'Que el PDF firmado y su certificado no han cambiado desde que se sellaron, y cuándo ocurrieron los eventos, según nuestros registros y una marca de tiempo independiente.',
                ]],
                ['h' => 'Qué no demuestra', 'list' => [
                    'La identidad legal de un firmante más allá del control de la dirección de correo (no se verifica ningún documento de identidad).',
                    'Que un documento sea válido, exigible o adecuado para su propósito, ni que cumpla los requisitos de notarización, testigos, registro o de un sector específico.',
                    'La veracidad del contenido del documento. TayonSign no es parte de tus acuerdos y no ofrece asesoría legal.',
                ]],
                ['h' => 'Tus responsabilidades', 'list' => [
                    'Envía solo documentos que tengas derecho a enviar, a personas que los esperan.',
                    'Elige una verificación de identidad adecuada (por ejemplo, el código de acceso) y decide si una firma electrónica es apropiada para cada documento.',
                    'Proporciona cualquier aviso adicional que exijan tu sector o la ley, y conserva tus propias copias.',
                ]],
                ['h' => 'Uso aceptable', 'p' => [
                    'No uses TayonSign para spam, phishing, fraude, acoso, contenido ilegal ni para hacerte pasar por otras personas. Podemos retener, cancelar o bloquear sobres y cuentas que parezcan abusivos, y cooperamos con solicitudes legales. Las revisiones automáticas pueden pausar un documento para revisión humana antes de enviarlo por correo.',
                ]],
                ['h' => 'Conservación, eliminación y exportación', 'p' => [
                    'Los documentos completados se conservan hasta que los elimines. Cuando eliminas un documento completado, todos los involucrados reciben un correo y pueden descargar una copia durante 7 días antes de que se eliminen los archivos. Los borradores sin uso durante 30 días y las solicitudes rechazadas, canceladas o vencidas después de 90 días se eliminan tras un aviso por correo. En todos los casos conservamos un registro del sobre, sus hashes y su registro de auditoría para que las copias se puedan seguir verificando. Puedes exportar tus documentos en cualquier momento.',
                ]],
                ['h' => 'Responsabilidad', 'p' => [
                    'En la medida en que lo permita la ley, Tayon no es responsable de daños indirectos o consecuentes, ni de la validez o exigibilidad de ningún documento firmado a través de TayonSign. Se aplican las limitaciones de los Términos de Uso de Tayon.',
                ]],
                ['h' => 'Contacto', 'p' => [
                    'Preguntas sobre estos términos o sobre un documento: support@tayon.ai. Para denunciar abusos, usa el enlace que aparece en cualquier correo de TayonSign.',
                ]],
            ],
        ],

        'disclosure' => [
            'h1' => 'Aviso sobre Registros y Firmas Electrónicas',
            'intro' => 'Cada firmante lee este aviso y lo acepta antes de firmar. La versión exacta que aceptó cada firmante queda en el registro de auditoría.',
            'sections' => [],
        ],
    ],

    'llms' => [
        'summary' => 'TayonSign by Tayon es una herramienta web gratuita de firma electrónica para documentos PDF. Los remitentes suben un PDF, agregan firmantes y campos, y lo envían por correo; los firmantes firman en el navegador sin cuenta. Los PDF completados se sellan (PAdES) con una marca de tiempo confiable, incluyen un Certificado de Finalización y un registro de auditoría encadenado con hashes, y cualquiera puede verificarlos en sign.tayon.app/verify/<ID>. Diseñado para la Ley ESIGN y la UETA de EE. UU.; no notariza ni ofrece asesoría legal.',
    ],
];
