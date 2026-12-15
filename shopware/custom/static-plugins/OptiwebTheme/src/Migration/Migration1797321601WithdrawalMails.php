<?php declare(strict_types=1);

namespace OptiwebTheme\Migration;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * The two mails of Shopware's withdrawal form ("Odstop od pogodbe"): the confirmation to
 * the customer and the notice to the shop. Core only ships English and German, so the
 * Slovenian rows hold the English text. This rewrites them in Slovenian, styled for the
 * Sivanka mail header and footer (Migration1791800001) like the enquiry mails.
 *
 * Only a row still holding core's subject is touched, so admin edits survive.
 */
class Migration1797321601WithdrawalMails extends MigrationStep
{
    private const CUSTOMER = 'revocation_request.customer';
    private const MERCHANT = 'revocation_request.merchant';

    private const CORE_SUBJECTS = [
        self::CUSTOMER => 'Revocation request sent',
        self::MERCHANT => 'Revocation request received',
    ];

    public function getCreationTimestamp(): int
    {
        return 1797321601;
    }

    public function update(Connection $connection): void
    {
        $rows = $connection->fetchAllAssociative(
            'SELECT t.mail_template_id, t.language_id, t.subject, y.technical_name
             FROM mail_template_translation t
             JOIN mail_template m ON m.id = t.mail_template_id
             JOIN mail_template_type y ON y.id = m.mail_template_type_id
             JOIN language l ON l.id = t.language_id
             JOIN locale lo ON lo.id = l.locale_id
             WHERE y.technical_name IN (:types) AND lo.code LIKE \'sl-%\'',
            ['types' => array_keys(self::CORE_SUBJECTS)],
            ['types' => ArrayParameterType::STRING]
        );

        foreach ($rows as $row) {
            if ($row['subject'] !== self::CORE_SUBJECTS[$row['technical_name']]) {
                continue;
            }

            $customer = $row['technical_name'] === self::CUSTOMER;

            $connection->update('mail_template_translation', [
                'subject' => $customer
                    ? 'Prejeli smo vaš odstop od pogodbe'
                    : 'Nov odstop od pogodbe: naročilo {{ revocationRequestFormData.contractNumber }}',
                'description' => $customer
                    ? 'Potrdilo kupcu, da je bil odstop od pogodbe prejet.'
                    : 'Obvestilo trgovini o novem odstopu od pogodbe.',
                'content_html'  => $customer ? $this->customerHtml() : $this->merchantHtml(),
                'content_plain' => $customer ? $this->customerPlain() : $this->merchantPlain(),
                // Marks the row as edited, so core's repair migrations leave it alone.
                'updated_at' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ], [
                'mail_template_id' => $row['mail_template_id'],
                'language_id'      => $row['language_id'],
            ]);
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function customerHtml(): string
    {
        return <<<'TWIG'
<h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.3;font-weight:normal;color:#5C1229;">Prejeli smo vaš odstop od pogodbe</h1>
<p style="margin:0 0 12px;">Pozdravljeni, {{ revocationRequestFormData.firstName }}!</p>
<p style="margin:0 0 24px;">Potrjujemo, da smo prejeli vašo izjavo o odstopu od pogodbe za naročilo <strong>{{ revocationRequestFormData.contractNumber }}</strong>. Spodaj je povzetek tega, kar ste nam poslali.</p>
TWIG
            . "\n" . $this->dataHtml() . "\n" . <<<'TWIG'
<p style="margin:0 0 16px;">Blago nam vrnite najpozneje v 14 dneh po sporočilu o odstopu na naslov: Trgovina Šivanka, Cesta Staneta Žagarja 32, 4000 Kranj. Priložite kopijo računa ali številko naročila.</p>
<p style="margin:0 0 16px;">Če imate vprašanje, nam pišite na <a href="mailto:info@sivanka.com" style="color:#8E2247;">info@sivanka.com</a>.</p>
<p style="margin:0;">Lep pozdrav,<br>Trgovina ŠIVANKA</p>
TWIG;
    }

    private function merchantHtml(): string
    {
        return <<<'TWIG'
<h1 style="margin:0 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:24px;line-height:1.3;font-weight:normal;color:#5C1229;">Nov odstop od pogodbe</h1>
<p style="margin:0 0 24px;color:#6B5A55;font-size:14px;">Prejeto prek obrazca v spletni trgovini. Odstop je shranjen tudi v administraciji med povpraševanji.</p>
TWIG
            . "\n" . $this->dataHtml();
    }

    private function dataHtml(): string
    {
        return <<<'TWIG'
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;font-size:14px;line-height:1.5;">
<tr><td style="padding:2px 16px 2px 0;color:#6B5A55;">Številka naročila</td><td style="padding:2px 0;"><strong>{{ revocationRequestFormData.contractNumber }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0;color:#6B5A55;">Ime</td><td style="padding:2px 0;">{{ revocationRequestFormData.firstName }} {{ revocationRequestFormData.lastName }}</td></tr>
<tr><td style="padding:2px 16px 2px 0;color:#6B5A55;">E-pošta</td><td style="padding:2px 0;"><a href="mailto:{{ revocationRequestFormData.email }}" style="color:#8E2247;text-decoration:none;">{{ revocationRequestFormData.email }}</a></td></tr>
<tr><td style="padding:2px 16px 2px 0;color:#6B5A55;">Oddano</td><td style="padding:2px 0;">{{ revocationRequestFormData.submitTime|format_datetime('medium', 'short', locale='sl-SI') }}</td></tr>
</table>
{% if revocationRequestFormData.comment|default %}
<p style="margin:0 0 4px;font-weight:bold;color:#5C1229;">Opomba</p>
<div style="margin:0 0 24px;padding:14px 16px;background-color:#FDF8F2;border-left:3px solid #8E2247;font-size:14px;">{{ revocationRequestFormData.comment|nl2br }}</div>
{% endif %}
TWIG;
    }

    private function customerPlain(): string
    {
        return <<<'TWIG'
Prejeli smo vaš odstop od pogodbe

Pozdravljeni, {{ revocationRequestFormData.firstName }}!

Potrjujemo, da smo prejeli vašo izjavo o odstopu od pogodbe za naročilo {{ revocationRequestFormData.contractNumber }}.

TWIG
            . "\n" . $this->dataPlain() . "\n" . <<<'TWIG'

Blago nam vrnite najpozneje v 14 dneh po sporočilu o odstopu na naslov: Trgovina Šivanka, Cesta Staneta Žagarja 32, 4000 Kranj. Priložite kopijo računa ali številko naročila.

Če imate vprašanje, nam pišite na info@sivanka.com.

Lep pozdrav,
Trgovina ŠIVANKA
TWIG;
    }

    private function merchantPlain(): string
    {
        return "Nov odstop od pogodbe\n\n" . $this->dataPlain();
    }

    private function dataPlain(): string
    {
        return <<<'TWIG'
Številka naročila: {{ revocationRequestFormData.contractNumber }}
Ime: {{ revocationRequestFormData.firstName }} {{ revocationRequestFormData.lastName }}
E-pošta: {{ revocationRequestFormData.email }}
Oddano: {{ revocationRequestFormData.submitTime|format_datetime('medium', 'short', locale='sl-SI') }}
{% if revocationRequestFormData.comment|default %}
Opomba: {{ revocationRequestFormData.comment }}
{% endif %}
TWIG;
    }
}
