<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/* Section 115BAA / 115BAB: the regime starts in a given financial year (earlier years keep additional depreciation), and the part of the
   brought-forward unabsorbed depreciation that came from additional depreciation is forfeited in that year.
   Folded into the CREATE TABLE statements of database/pos_single_fresh_install.sql and pos_single_demo.sql (rule 11 in .claude/CLAUDE.md). */
class AddRegimeStartAndAdditionalPart extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('RegimeFromFY', 'asset_settings')) {
            $this->db->query("ALTER TABLE `asset_settings` ADD COLUMN `RegimeFromFY` SMALLINT DEFAULT NULL COMMENT 'first FY taxed under 115BAA/115BAB; NULL = every year' AFTER `TaxRegime`");
        }
        if (! $this->db->fieldExists('OpeningAdditionalPart', 'asset_tax_years')) {
            $this->db->query("ALTER TABLE `asset_tax_years` ADD COLUMN `OpeningAdditionalPart` DECIMAL(14,2) NOT NULL DEFAULT '0.00' COMMENT 'part of the b/f unabsorbed depreciation due to additional depreciation; used in the first year of the concessional regime' AFTER `OpeningUnabsorbed`");
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('OpeningAdditionalPart', 'asset_tax_years')) {
            $this->db->query('ALTER TABLE `asset_tax_years` DROP COLUMN `OpeningAdditionalPart`');
        }
        if ($this->db->fieldExists('RegimeFromFY', 'asset_settings')) {
            $this->db->query('ALTER TABLE `asset_settings` DROP COLUMN `RegimeFromFY`');
        }
    }
}
