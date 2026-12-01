<?php
/** Nombres comunes en Colombia, para reconocer el nombre dentro de un correo ("camila.r23@…" -> Camila). */
if (!defined('ABSPATH')) {
    exit;
}

function zp_nombres_comunes()
{
    static $n = null;
    if ($n === null) {
        $n = array_flip(explode(' ', 'adriana alba alejandra alejandro alexandra alexander alfonso alicia alirio alvaro amalia ana andrea andres angela angelica angie anderson antonia antonio arturo aura beatriz bernardo blanca brayan brenda camila camilo carla carlos carmen carolina catalina cecilia cesar clara claudia constanza cristian cristina daniel daniela danna david diana diego dora edgar edwar edwin elena eliana elizabeth elsa emilia emilio emily enrique erika esteban estefania estela eugenia eva evelyn fabian fabiola federico felipe fernanda fernando flor francisco gabriel gabriela german gerardo gina gisela gladys gloria guillermo gustavo hector helena hernan hugo ingrid irene isabel isabella ivan jaime javier jennifer jessica jhon jimena joaquin johana johanna jonathan jorge jose josefina juan juana julia julian juliana julio karen karina katherine kelly kevin laura leidy leonardo lida liliana lina lorena lucia luis luisa luz manuel manuela marcela marco marcos margarita maria mariana mariela marina mario marisol marta martha martin mateo mauricio maximiliano melissa mercedes miguel milena miriam monica nancy natalia nelson nestor nicolas nicole norma olga oscar pablo paola patricia paula pedro pilar rafael ramiro ramon raquel raul ricardo roberto rocio rodrigo rosa rosario ruben ruth salome samuel sandra santiago sara sebastian sergio silvia simon sofia sonia stella stephanie susana tatiana teresa tomas valentina valeria vanessa veronica victor victoria viviana walter wilson ximena yaneth yesenia yolanda yuliana yulieth zulma'));
    }
    return $n;
}
