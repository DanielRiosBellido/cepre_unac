<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ColaCorreoService;
use Config\Database;

class CorreoController extends BaseController
{
    public function index()
    {
        $db     = Database::connect();
        $estado = trim((string) ($this->request->getGet('estado') ?? ''));
        $validos = ['pendiente', 'enviando', 'enviado', 'fallido'];
        if (!in_array($estado, $validos, true)) {
            $estado = '';
        }

        // KPIs globales
        $kpis = [
            'pendientes' => $db->table('cola_correos')->whereIn('estado', ['pendiente', 'enviando'])->countAllResults(),
            'enviados'   => $db->table('cola_correos')->where('estado', 'enviado')->countAllResults(),
            'fallidos'   => $db->table('cola_correos')->where('estado', 'fallido')->countAllResults(),
        ];

        $builder = $db->table('cola_correos')
            ->select('id_correo, destinatario, nombre_destinatario, asunto, tipo, estado, intentos, max_intentos, proximo_intento_en, enviado_en, ultimo_error, creado_en')
            ->orderBy('id_correo', 'DESC')
            ->limit(100);

        if ($estado !== '') {
            $builder->where('estado', $estado);
        }

        $correos = $builder->get()->getResultArray();

        return view('admin/cola_correos', [
            'kpis'          => $kpis,
            'correos'       => $correos,
            'filtro_estado' => $estado,
        ]);
    }

    /**
     * Permite corregir el destinatario (opcional) y volver a encolar un correo fallido o pendiente.
     */
    public function reintentar(int $idCorreo)
    {
        $db     = Database::connect();
        $correo = $db->table('cola_correos')->where('id_correo', $idCorreo)->get()->getRowArray();

        if (!$correo) {
            return redirect()->to('/admin/correos')->with('error', 'Registro de correo no encontrado.');
        }

        $nuevoDest = trim((string) ($this->request->getPost('destinatario') ?? $correo['destinatario']));
        if ($nuevoDest === '' || !filter_var($nuevoDest, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/admin/correos')->with('error', 'Ingresa un correo destinatario válido para reintentar el envío.');
        }

        $db->table('cola_correos')->where('id_correo', $idCorreo)->update([
            'destinatario'       => mb_substr($nuevoDest, 0, 190, 'UTF-8'),
            'estado'             => 'pendiente',
            'intentos'           => 0,
            'proximo_intento_en' => date('Y-m-d H:i:s'),
            'ultimo_error'       => null,
        ]);

        return redirect()->to('/admin/correos')
            ->with('mensaje', "Correo #{$idCorreo} actualizado ({$nuevoDest}) y programado para reintento inmediato.");
    }

    /**
     * Botón secundario para pruebas locales: despacha hasta 15 correos pendientes en línea.
     */
    public function procesarLote()
    {
        $servicio = new ColaCorreoService();
        $res      = $servicio->procesarLote(15);

        $msg = sprintf(
            'Lote procesado (%d): %d enviado(s), %d programado(s) para reintento, %d fallido(s)%s.',
            $res['procesados'],
            $res['enviados'],
            $res['reintentos'],
            $res['fallidos'],
            $res['recuperados'] > 0 ? ", {$res['recuperados']} recuperado(s)" : ''
        );

        return redirect()->to('/admin/correos')->with('mensaje', $msg);
    }
}
