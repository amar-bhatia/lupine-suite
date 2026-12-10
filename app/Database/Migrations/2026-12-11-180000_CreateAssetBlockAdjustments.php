<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/* Section 115BAA proviso: the forfeited unabsorbed additional depreciation is added back to the written down value of the block it belongs to.
   One row per company, financial year and block; folded into database/pos_single_fresh_install.sql and pos_single_demo.sql (rule 11). */
class CreateAssetBlockAdjustments extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('asset_block_adjustments')) {
            return;
        }

        $this->db->query("CREATE TABLE `asset_block_adjustments` (
            `CompID` INT NOT NULL,
            `FYStart` SMALLINT NOT NULL,
            `BlockKey` VARCHAR(40) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL COMMENT 'AssetClassID|rate, as built by Asset_engine::taxBlocks',
            `WdvAddBack` DECIMAL(14,2) NOT NULL DEFAULT '0.00',
            `UpdatedByRegisteredUserID` INT DEFAULT NULL,
            `UpdatedByRegisteredUserDate` DATETIME DEFAULT NULL,
            PRIMARY KEY (`CompID`,`FYStart`,`BlockKey`),
            KEY `UpdatedByRegisteredUserID` (`UpdatedByRegisteredUserID`),
            CONSTRAINT `asset_block_adjustments_ibfk_1` FOREIGN KEY (`CompID`) REFERENCES `company_master` (`CompID`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `asset_block_adjustments_ibfk_2` FOREIGN KEY (`UpdatedByRegisteredUserID`) REFERENCES `registered_users` (`ID`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS `asset_block_adjustments`');
    }
}
