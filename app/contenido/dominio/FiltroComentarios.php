<?php
namespace App\Contenido\Dominio;

// >>> Censura de palabras con variantes, respetando el texto Unicode.
final class FiltroComentarios
{
    public static function filtrar(string $texto): string
    {
        $palabras = ['mierda', 'puta', 'idiota', 'imbecil'];
        $equivalencias = [
            'a' => '[a4@áàä]', 'e' => '[e3éèë]', 'i' => '[i1!íìï]',
            'o' => '[o0óòö]', 'u' => '[uüvúù]', 's' => '[s5$]',
            't' => '[t7]', 'c' => '[cç]', 'b' => '[b8]', 'g' => '[g9]',
        ];

        foreach ($palabras as $palabra) {
            $letras = [];
            foreach (str_split($palabra) as $letra) {
                $letras[] = $equivalencias[$letra] ?? preg_quote($letra, '/');
            }
            $patron = '/(?<![\p{L}\p{N}])' . implode('[^\p{L}\p{N}]*', $letras) . '(?![\p{L}\p{N}])/iu';
            $texto = preg_replace_callback($patron, static function (array $coincidencia): string {
                return mb_substr($coincidencia[0], 0, 1, 'UTF-8')
                    . str_repeat('*', mb_strlen($coincidencia[0], 'UTF-8') - 1);
            }, $texto) ?? $texto;
        }
        return $texto;
    }
}
