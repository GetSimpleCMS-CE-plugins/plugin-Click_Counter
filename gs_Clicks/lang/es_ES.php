<?php

$i18n = [

// ── Basics ────────────────────────────────────────────────────────────────
	'lang_Menu_Title'            => 'Contador de Clics',
	'lang_Page_Title'            => 'Contador de Clics',
	'lang_Description'           => 'Cuenta los clics de cualquier enlace o botón mediante shortcode, etiqueta de plantilla o un simple atributo de datos.',

// ── Admin tabs ────────────────────────────────────────────────────────────
	'lang_Tab_Links'             => 'Todos los enlaces',
	'lang_Tab_Settings'          => 'Configuración',
	'lang_Tab_Usage'             => 'Uso',

// ── All Links tab ─────────────────────────────────────────────────────────
	'lang_No_Clicks'             => 'Aún no hay clics. En cuanto se haga clic en un enlace con seguimiento, aparecerá aquí.',
	'lang_Col_ObjectId'          => 'ID del enlace/botón',
	'lang_Col_TotalClicks'       => 'Clics',
	'lang_Col_LastClick'         => 'Último clic',
	'lang_Reset'                 => 'Reiniciar',
	'lang_Reset_Confirm'         => '¿Quieres reiniciar el contador de este enlace? Esta acción no se puede deshacer.',
	'lang_Reset_Done'            => 'Se ha reiniciado el contador de este enlace.',
	'lang_Settings_Saved'        => 'Configuración guardada.',

// ── Settings tab ──────────────────────────────────────────────────────────
	'lang_Dedupe_Label'          => 'Tiempo de espera anti-spam (minutos)',
	'lang_Dedupe_Hint'           => 'Tiempo durante el que se ignoran los clics repetidos del mismo visitante en el mismo enlace antes de volver a contarlos. Si pones 0, se contará cada clic.',
	'lang_Save_Settings'         => 'Guardar configuración',
	'lang_Salt_Head'             => 'Salt anti-spam',
	'lang_Salt_Hint'             => 'Se utiliza para anonimizar las direcciones IP antes de almacenarlas. Se genera automáticamente, sin necesidad de configuración. Al regenerarlo, se reinicia temporalmente la protección anti-spam para quienes estén navegando en ese momento, pero el número de clics no se ve afectado.',
	'lang_Salt_Last_Updated'     => 'Generado por última vez: %s',
	'lang_Salt_Regenerate'       => 'Regenerar',
	'lang_Salt_Regenerate_Confirm' => '¿Quieres regenerar el salt anti-spam? Esto reinicia temporalmente la protección anti-spam para los usuarios que estén navegando en este momento, pero no afecta al contador de clics.',
	'lang_Salt_Regenerated'      => 'Salt anti-spam regenerado.',

// ── Usage tab ─────────────────────────────────────────────────────────────
	'lang_Usage_Shortcode_Head'  => 'Shortcode',
	'lang_Usage_Shortcode_Body'  => 'Úsalo dentro del contenido de una página o entrada:',
	'lang_Usage_Template_Head'   => 'Etiqueta de plantilla',
	'lang_Usage_Template_Body'   => 'Úsala directamente en los archivos del tema:',
	'lang_Usage_ShowCount_Body'  => 'Añade <code>show_count</code> para mostrar el número de clics junto al enlace:',
	'lang_Usage_CountFormat_Body'=> 'Personaliza el texto del contador con <code>count_format</code> (%d se sustituirá por el número):',
	'lang_Usage_Attrs_Head'      => 'Atributos disponibles',
	'lang_Usage_Attr'            => 'Atributo',
	'lang_Usage_Values'          => 'Valores',
	'lang_Usage_Default'         => 'Predeterminado',
	'lang_Usage_Required'        => 'obligatorio',

	'lang_Usage_Direct_Head'     => 'Hacer seguimiento de un enlace o botón existente',
	'lang_Usage_Direct_Intro'    => 'No necesitas usar el shortcode ni la etiqueta de plantilla. Solo añade <code>data-gsc-id</code> a cualquier <code>&lt;a&gt;</code> o <code>&lt;button&gt;</code> que ya exista en el HTML de tu tema o página y se registrarán automáticamente los clics:',
	'lang_Usage_Direct_Note'     => 'Es la mejor opción cuando ya controlas el HTML: botones con clases personalizadas, enlaces de descarga existentes o cualquier otro enlace.',

	'lang_Usage_Count_Head'      => 'Solo el contador, sin enlace',
	'lang_Usage_Count_Intro'     => '¿Ya tienes un enlace (como el de arriba) y solo quieres mostrar su contador en otra parte de la página - un pie de foto, una insignia, una frase - sin otro enlace al lado?',
	'lang_Usage_Count_Shortcode_Body' => 'En el contenido de una página o entrada:',
	'lang_Usage_Count_Format_Body'    => 'Personaliza el número con format (%d se sustituirá por el número):',
	'lang_Usage_Count_Template_Body'  => 'En los archivos del tema, <code>GSCC_get_count($object_id)</code> por sí solo devuelve el número tal cual - solo tienes que mostrarlo con echo donde lo necesites:',

	'lang_Usage_Top_Head'        => 'Lista de descargas más populares',
	'lang_Usage_Top_Intro'       => 'Muestra una lista ordenada de los enlaces con más clics, incluyendo enlaces funcionales, siempre que cada uno se haya mostrado al menos una vez mediante el shortcode o la etiqueta de plantilla (así es como el plugin recuerda su URL y su texto). Los IDs registrados únicamente mediante <code>data-gsc-id</code> aparecerán solo con su ID, ya que el plugin nunca llegó a conocer su URL.',
	'lang_Top_Empty'             => 'Aún no hay clics.',

	'lang_Usage_Raw_Head'        => 'Varias descargas en markup personalizado (PHP)',
	'lang_Usage_Raw_Intro'       => 'Para toda una página de elementos a la vez - una cuadrícula de tarjetas, una lista popular con diseño propio - recorre en bucle las mismas funciones de datos en lugar de llamarlas una a una:',
	'lang_Usage_Raw_Count_Body'  => '<code>GSCC_get_count($object_id)</code> en un bucle sobre tus propias tarjetas:',
	'lang_Usage_Raw_Top_Body'    => '<code>GSCC_get_top($limit)</code> devuelve los mismos datos ordenados que la lista de descargas más populares, como un array simple, para que puedas maquetarlos como quieras:',
	'lang_Usage_Raw_Return_Note' => '<code>GSCC_render_link()</code> y <code>GSCC_render_top_list()</code> devuelven una cadena de texto en lugar de imprimirla directamente - por eso existen <code>gs_click_link()</code> y <code>gs_click_top_list()</code>, para ahorrarte tener que envolver cada llamada en <code>echo</code>.',
	'lang_Usage_Raw_Metadata_Note' => 'Solo los IDs mostrados al menos una vez mediante el shortcode o la etiqueta de plantilla tienen una URL/texto guardados, así que <code>GSCC_get_top()</code> devuelve <code>url</code>/<code>label</code> nulos para cualquier ID registrado únicamente mediante un atributo <code>data-gsc-id</code> directo o consultado solo con <code>GSCC_get_count()</code> - gestiona ese caso igual que hace la lista de descargas más populares arriba.',

	'lang_Usage_Cards_Head'      => 'Contadores por elemento en un diseño de tarjetas',
	'lang_Usage_Cards_Intro'     => 'Si tienes una página de tarjetas (galerías, listados de plugins, etc.) generadas con JavaScript, añade un contenedor junto al título o botón de cada elemento y rellena todos los contadores de una sola vez cuando las tarjetas ya existan:',
	'lang_Usage_Cards_Note'      => '<code>getCounts()</code> acepta cualquier cantidad de IDs en una sola petición, por lo que funciona igual de bien con 5 tarjetas que con 500.',

	'lang_Usage_JS_Head'         => 'Contenido dinámico generado con JavaScript',
	'lang_Usage_JS_Intro'        => 'Se utiliza el mismo atributo <code>data-gsc-id</code>, pero añadido al HTML generado con JavaScript. Después de insertar nuevos elementos en la página, llama a <code>GSClicks.init()</code> para inicializar los que aún no se hayan registrado:',
	'lang_Usage_JS_Note'         => '<code>init()</code> puede llamarse tantas veces como quieras; los elementos ya inicializados se omiten automáticamente. Usa <code>GSClicks.getCounts(ids)</code> para obtener contadores en tiempo real o <code>GSClicks.getTop(limit)</code> para generar una lista de las descargas más populares dentro de tu propio HTML, en lugar de <code>show_count</code> o del shortcode <code>{gs-click-top}</code>.',

	'lang_Usage_Attach_Head'     => 'Añadir data-gsc-id a enlaces que no puedes editar',
	'lang_Usage_Attach_Intro'    => 'Si un enlace lo genera otro plugin o tema y no puedes añadir data-gsc-id a su HTML, asigna el atributo desde tu propio script cuando la página ya se haya cargado. El siguiente ejemplo localiza cada elemento de la página, busca su ID y asigna data-gsc-id al enlace de ese elemento:',
	'lang_Usage_Attach_Note'     => 'La llamada a GSClicks.init() es obligatoria. El plugin registra sus eventos de clic cuando termina de cargarse la página, antes de que tu script haya añadido los atributos, así que no los detectará hasta que le pidas que vuelva a buscarlos. Tu script debe ejecutarse después de que se cargue gs_Clicks.js (por ejemplo, en el pie del tema) para que GSClicks exista.',

	'lang_Usage_References_Head' => 'Referencia',
	'lang_Usage_Click_To_Select' => 'Haz clic para seleccionar',

];