<?php

use yii\db\Migration;

class m261211_000001_create_invoice extends Migration
{
    public function safeUp()
    {
        $this->createTable('invoice', [
            'id' => $this->primaryKey()->unsigned(),
            'booking_id' => $this->integer()->unsigned()->notNull()->unique(),
            'listing_id' => $this->integer()->unsigned()->notNull(),
            'guest' => $this->string(120)->notNull(),
            'amount' => $this->integer()->unsigned()->notNull()->comment('cents'),
            'currency' => $this->string(3)->notNull()->defaultValue('EUR'),
            'status' => $this->string(10)->notNull()->defaultValue('open'),
            'payment_id' => $this->string(64)->null(),
            'created_at' => $this->timestamp()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'paid_at' => $this->timestamp()->null(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->createIndex('idx_invoice_status', 'invoice', 'status');
    }

    public function safeDown()
    {
        $this->dropTable('invoice');
    }
}
