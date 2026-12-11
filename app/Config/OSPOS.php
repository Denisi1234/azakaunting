<?php

namespace Config;

use App\Libraries\TenantContext;
use App\Models\Appconfig;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Config\BaseConfig;
use Exception;

/**
 * This class holds the configuration options stored from the database so that on launch those settings can be cached
 * once in memory.  The settings are referenced frequently, so there is a significant performance hit to not storing
 * them.
 */
class OSPOS extends BaseConfig
{
    public array $settings     = [];
    public string $commit_sha1 = 'dev';    // TODO: Travis scripts need to be updated to replace this with the commit hash on build
    private CacheInterface $cache;

    public function __construct()
    {
        parent::__construct();
        $this->cache = Services::cache();
        $this->set_settings();
    }

    public function set_settings(): void
    {
        $this->loadBaseSettings();

        if (TenantContext::isOrganizationScoped()) {
            try {
                $this->settings = TenantContext::getEffectiveSettings($this->settings);
            } catch (Exception $e) {
                log_message('error', 'Failed to apply organization settings: ' . $e->getMessage());
            }
        }
    }

    private function loadBaseSettings(): void
    {
        $this->settings = self::neutralDefaults();
        $cache          = $this->cache->get('settings');

        if ($cache) {
            $this->settings = array_merge($this->settings, decode_array($cache));

            return;
        }

        try {
            $db = Database::connect();
            $db->resetDataCache();

            if (! $db->tableExists('app_config')) {
                return;
            }

            $appconfig = model(Appconfig::class);

            foreach ($appconfig->get_all()->getResult() as $app_config) {
                $this->settings[$app_config->key] = $app_config->value;
            }

            $this->cache->save('settings', encode_array($this->settings));
        } catch (Exception $e) {
            $this->settings = self::neutralDefaults();
        }
    }

    /**
     * Neutral software defaults shared safely across organizations when a tenant
     * has not yet saved its own value. Never contains business-specific data.
     *
     * @return array<string, string>
     */
    public static function neutralDefaults(): array
    {
        return [
            'company'                           => '',
            'company_logo'                      => '',
            'company_stamp'                     => '',
            'address'                           => '',
            'phone'                             => '',
            'email'                             => '',
            'fax'                               => '',
            'website'                           => '',
            'return_policy'                     => '',
            'tax_id'                            => '',
            'language'                          => 'english',
            'language_code'                     => 'en',
            'theme'                             => 'flatly',
            'timezone'                          => 'UTC',
            'dateformat'                        => 'm/d/Y',
            'timeformat'                        => 'H:i:s',
            'number_locale'                     => 'en_US',
            'currency_symbol'                   => 'TZS',
            'currency_code'                     => 'TZS',
            'currency_decimals'                 => '2',
            'currency_side'                     => '0',
            'cash_decimals'                     => '0',
            'cash_rounding_code'                => '0',
            'tax_decimals'                      => '2',
            'quantity_decimals'                 => '0',
            'thousands_separator'               => '1',
            'decimal_point'                     => '.',
            'country_codes'                     => 'tz',
            'financial_year'                    => '1',
            'payment_options_order'             => 'cashdebitcredit',
            'custom_payment_methods'            => '[]',
            'payment_reference_code_min'        => '3',
            'payment_reference_code_max'        => '20',
            'default_register_mode'             => 'sale',
            'date_or_time_format'               => '',
            'account_number'                    => '',
            'lines_per_page'                    => '25',
            'login_form'                        => 'floating_labels',
            'category_dropdown'                 => '0',
            'multi_pack_enabled'                => '0',
            'include_hsn'                       => '0',
            'derive_sale_quantity'              => '0',
            'receiving_calculate_average_price' => '0',
            'default_sales_discount'            => '0',
            'default_sales_discount_type'       => '0',
            'default_receivings_discount'       => '0',
            'default_receivings_discount_type'  => '0',
            'enforce_privacy'                   => '0',
            'giftcard_number'                   => 'series',
            'gcaptcha_enable'                   => '0',
            'gcaptcha_site_key'                 => '',
            'gcaptcha_secret_key'               => '',
            'notify_horizontal_position'        => 'center',
            'notify_vertical_position'          => 'bottom',
            'image_allowed_types'               => 'gif|jpg|png',
            'image_max_width'                   => '800',
            'image_max_height'                  => '680',
            'image_max_size'                    => '1024',
            'suggestions_first_column'          => 'name',
            'suggestions_second_column'         => '',
            'suggestions_third_column'          => '',
            'tax_included'                      => '0',
            'default_tax_1_name'                => '',
            'default_tax_1_rate'                => '',
            'default_tax_2_name'                => '',
            'default_tax_2_rate'                => '',
            'default_tax_code'                  => '',
            'default_tax_category'              => '',
            'default_tax_jurisdiction'          => '',
            'use_destination_based_tax'         => '0',
            'barcode_type'                      => 'Code39',
            'barcode_quality'                   => '100',
            'barcode_width'                     => '250',
            'barcode_height'                    => '50',
            'barcode_font'                      => '0',
            'barcode_font_size'                 => '10',
            'barcode_first_row'                 => 'category',
            'barcode_second_row'                => 'item_code',
            'barcode_third_row'                 => 'unit_price',
            'barcode_num_in_row'                => '2',
            'barcode_page_width'                => '100',
            'barcode_page_cellspacing'          => '20',
            'barcode_content'                   => 'id',
            'barcode_generate_if_empty'         => '0',
            'barcode_formats'                   => '[]',
            'allow_duplicate_barcodes'          => '0',
            'invoice_enable'                    => '1',
            'invoice_type'                      => 'invoice',
            'line_sequence'                     => '0',
            'sales_invoice_format'              => '{CO}',
            'recv_invoice_format'               => '{CO}',
            'sales_quote_format'                => 'Q-%Y-{QSEQ:5}',
            'sales_delivery_note_format'        => 'DN-%Y-{DSEQ:5}',
            'work_order_enable'                 => '0',
            'work_order_format'                 => 'W-%Y-{WSEQ:5}',
            'last_used_invoice_number'          => '0',
            'last_used_quote_number'            => '0',
            'last_used_work_order_number'       => '0',
            'invoice_default_comments'          => '',
            'invoice_email_message'             => '',
            'quote_default_comments'            => '',
            'quote_payment_details'             => '',
            'quote_terms_and_conditions'        => '',
            'receipt_template'                  => 'receipt_default',
            'receipt_font_size'                 => '12',
            'receipt_show_company_name'         => '1',
            'receipt_show_taxes'                => '0',
            'receipt_show_total_discount'       => '0',
            'receipt_show_description'          => '1',
            'receipt_show_serialnumber'         => '1',
            'receipt_show_tax_ind'              => '0',
            'print_silently'                    => '1',
            'print_header'                      => '0',
            'print_footer'                      => '0',
            'print_top_margin'                  => '0',
            'print_bottom_margin'               => '0',
            'print_left_margin'                 => '0',
            'print_right_margin'                => '0',
            'print_delay_autoreturn'            => '2',
            'print_receipt_check_behaviour'     => 'always',
            'email_receipt_check_behaviour'     => 'always',
            'customer_reward_enable'            => '0',
            'dinner_table_enable'               => '0',
            'credit_note_approval_threshold'    => '0',
            'credit_note_notification_email'    => '',
            'mailchimp_api_key'                 => '',
            'mailchimp_list_id'                 => '',
            'protocol'                          => 'mail',
            'mailpath'                          => '/usr/sbin/sendmail',
            'smtp_host'                         => '',
            'smtp_user'                         => '',
            'smtp_pass'                         => '',
            'smtp_port'                         => '465',
            'smtp_timeout'                      => '5',
            'smtp_crypto'                       => 'ssl',
            'msg_msg'                           => '',
            'msg_uid'                           => '',
            'msg_src'                           => '',
            'msg_pwd'                           => '',
        ];
    }

    private function getDefaultSettings(): array
    {
        return self::neutralDefaults();
    }

    public function update_settings(): void
    {
        $this->cache->delete('settings');
        TenantContext::clearCache();
        $this->set_settings();
    }
}
