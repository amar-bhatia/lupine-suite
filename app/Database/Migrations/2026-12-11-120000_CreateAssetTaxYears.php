<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/* Unabsorbed depreciation (sec 32(2)): the figures the return gives that the books cannot know, one row per company per financial year.
   The same table is folded into database/pos_single_fresh_install.sql and pos_single_demo.sql (rule 11 in .claude/CLAUDE.md). */
class CreateAssetTaxYears extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('asset_tax_years')) {
            return;     /* already created by the install file */
        }

        $this->db->query("CREATE TABLE `asset_tax_years` (
            `CompID` INT NOT NULL,
            `FYStart` SMALLINT NOT NULL COMMENT 'start year of the financial year, e.g. 2026 for 2026-27',
            `IncomeBeforeDepreciation` DECIMAL(14,2) NOT NULL DEFAULT '0.00' COMMENT 'income of all heads except salary before this depreciation; may be negative',
            `LossSetOff` DECIMAL(14,2) NOT NULL DEFAULT '0.00' COMMENT 'business losses of earlier years set off this year',
            `OpeningUnabsorbed` DECIMAL(14,2) NOT NULL DEFAULT '0.00' COMMENT 'brought-forward unabsorbed depreciation; read for the first year entered only',
            `UpdatedByRegisteredUserID` INT DEFAULT NULL,
            `UpdatedByRegisteredUserDate` DATETIME DEFAULT NULL,
            PRIMARY KEY (`CompID`,`FYStart`),
            KEY `UpdatedByRegisteredUserID` (`UpdatedByRegisteredUserID`),
            CONSTRAINT `asset_tax_years_ibfk_1` FOREIGN KEY (`CompID`) REFERENCES `company_master` (`CompID`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `asset_tax_years_ibfk_2` FOREIGN KEY (`UpdatedByRegisteredUserID`) REFERENCES `registered_users` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS `asset_tax_years`');
    }
}
