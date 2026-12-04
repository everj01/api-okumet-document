<x-mail.layout
    tipo-notificacion="Invitación"
    titulo="Te invitaron a {{ $nombreNegocio }}"
    color-etiqueta="#4C7CF0"
    :logo-url="$logoUrl ?? null"
    :nombre-negocio="$nombreNegocio ?? null"
>
    <p style="margin:0 0 20px; font-size:14px; line-height:1.5;">
        Te invitaron a unirte a <strong>{{ $nombreNegocio }}</strong> en Okumet Document, con el rol de <strong>{{ $rolLegible }}</strong>.
        Haz clic en el botón para crear tu cuenta:
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding:8px 0 24px;">
                <table role="presentation" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="background-color:#2C3352; border-radius:8px;">
                            <a href="{{ $url }}" style="display:inline-block; padding:14px 32px; font-size:14px; font-weight:bold; color:#FFFFFF; text-decoration:none;">
                                Crear mi cuenta
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px; font-size:13px; line-height:1.5; color:#6B6D7E;">
        Este enlace vence en {{ $diasVigencia }} días y solo se puede usar una vez.
    </p>
    <p style="margin:0; font-size:13px; line-height:1.5; color:#6B6D7E;">
        Si no esperabas esta invitación, puedes ignorar este correo.
    </p>
</x-mail.layout>
