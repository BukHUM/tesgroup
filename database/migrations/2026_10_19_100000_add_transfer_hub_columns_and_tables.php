<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_factory')) {
            Schema::table('tb_factory', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_factory', 'can_receive_transfer')) {
                    $table->boolean('can_receive_transfer')->default(false)->after('parent_zone_id');
                }
                if (! Schema::hasColumn('tb_factory', 'can_dispose')) {
                    $table->boolean('can_dispose')->default(true)->after('can_receive_transfer');
                }
            });
        }

        if (Schema::hasTable('tb_car') && ! Schema::hasColumn('tb_car', 'vehicle_kind')) {
            Schema::table('tb_car', function (Blueprint $table) {
                $table->string('vehicle_kind', 20)->default('truck')->after('car_no')
                    ->comment('truck|head_10w|trailer|truck_6w|truck_4w');
            });
        }

        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction', 'delivery_mode')) {
                    $table->string('delivery_mode', 20)->default('direct')->after('factory_id')
                        ->comment('direct|via_transfer');
                }
                if (! Schema::hasColumn('tb_transaction', 'transfer_factory_id')) {
                    $table->unsignedBigInteger('transfer_factory_id')->nullable()->after('delivery_mode');
                }
                if (! Schema::hasColumn('tb_transaction', 'hub_received_at')) {
                    $table->timestamp('hub_received_at')->nullable()->after('factory_checked_in_at');
                }
            });

            if (! $this->indexExists('tb_transaction', 'idx_tx_transfer_hub_queue')) {
                Schema::table('tb_transaction', function (Blueprint $table) {
                    $table->index(
                        ['delivery_mode', 'hub_received_at', 'transfer_factory_id'],
                        'idx_tx_transfer_hub_queue'
                    );
                });
            }

            if (! $this->indexExists('tb_transaction', 'idx_tx_transfer_factory')) {
                Schema::table('tb_transaction', function (Blueprint $table) {
                    $table->index('transfer_factory_id', 'idx_tx_transfer_factory');
                });
            }
        }

        if (! Schema::hasTable('tb_transfer_shipment')) {
            Schema::create('tb_transfer_shipment', function (Blueprint $table) {
                $table->id();
                $table->string('trip_label', 32)->nullable()->comment('เช่น 122/69');
                $table->date('shipment_date');
                $table->date('disposed_date')->nullable()->comment('วันที่ลงขยะ / ชั่ง NON');
                $table->unsignedBigInteger('transfer_factory_id');
                $table->unsignedBigInteger('destination_factory_id')->nullable();
                $table->unsignedBigInteger('head_car_id')->nullable();
                $table->unsignedBigInteger('trailer_car_id')->nullable();
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->unsignedBigInteger('route_parent_zone_id')->nullable();
                $table->decimal('manifest_head_kg', 12, 2)->nullable();
                $table->decimal('manifest_trailer_kg', 12, 2)->nullable();
                $table->decimal('manifest_total_kg', 12, 2)->nullable();
                $table->decimal('non_head_kg', 12, 2)->nullable();
                $table->decimal('non_trailer_kg', 12, 2)->nullable();
                $table->decimal('non_total_kg', 12, 2)->nullable();
                $table->decimal('diff_kg', 12, 2)->nullable();
                $table->decimal('diff_pct', 10, 6)->nullable();
                $table->string('status', 20)->default('draft')
                    ->comment('draft|departed|arrived|completed|cancelled');
                $table->unsignedBigInteger('factory_visit_id')->nullable();
                $table->timestamp('departed_at')->nullable();
                $table->timestamp('arrived_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('update_by')->nullable();
                $table->unsignedTinyInteger('inactive')->default(0);
                $table->timestamps();

                $table->index(
                    ['transfer_factory_id', 'status', 'shipment_date'],
                    'idx_transfer_shipment_hub_status_date'
                );
                $table->index('destination_factory_id', 'idx_transfer_shipment_dest');
                $table->index('trip_label', 'idx_transfer_shipment_trip_label');
            });
        }

        if (! Schema::hasTable('tb_transfer_load')) {
            Schema::create('tb_transfer_load', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transaction_id');
                $table->unsignedBigInteger('loaded_onto_car_id');
                $table->decimal('weight_kg', 12, 2);
                $table->timestamp('loaded_at')->nullable();
                $table->unsignedBigInteger('loaded_by')->nullable();
                $table->unsignedBigInteger('transfer_factory_id');
                $table->string('photo_path', 500)->nullable();
                $table->unsignedBigInteger('transfer_shipment_id')->nullable();
                $table->unsignedTinyInteger('inactive')->default(0);
                $table->timestamps();

                $table->index('transaction_id', 'idx_transfer_load_tx');
                $table->index(
                    ['transfer_factory_id', 'transfer_shipment_id'],
                    'idx_transfer_load_hub_shipment'
                );
                $table->index('loaded_onto_car_id', 'idx_transfer_load_car');
            });
        }

        if (! Schema::hasTable('tb_transfer_shipment_item')) {
            Schema::create('tb_transfer_shipment_item', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transfer_shipment_id');
                $table->unsignedBigInteger('transfer_load_id');
                $table->decimal('weight_kg_snapshot', 12, 2);
                $table->timestamps();

                $table->unique(
                    ['transfer_shipment_id', 'transfer_load_id'],
                    'uq_transfer_shipment_load'
                );
                $table->index('transfer_load_id', 'idx_transfer_shipment_item_load');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transfer_shipment_item');
        Schema::dropIfExists('tb_transfer_load');
        Schema::dropIfExists('tb_transfer_shipment');

        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                if ($this->indexExists('tb_transaction', 'idx_tx_transfer_hub_queue')) {
                    $table->dropIndex('idx_tx_transfer_hub_queue');
                }
                if ($this->indexExists('tb_transaction', 'idx_tx_transfer_factory')) {
                    $table->dropIndex('idx_tx_transfer_factory');
                }
                foreach (['hub_received_at', 'transfer_factory_id', 'delivery_mode'] as $col) {
                    if (Schema::hasColumn('tb_transaction', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('tb_car') && Schema::hasColumn('tb_car', 'vehicle_kind')) {
            Schema::table('tb_car', function (Blueprint $table) {
                $table->dropColumn('vehicle_kind');
            });
        }

        if (Schema::hasTable('tb_factory')) {
            Schema::table('tb_factory', function (Blueprint $table) {
                foreach (['can_dispose', 'can_receive_transfer'] as $col) {
                    if (Schema::hasColumn('tb_factory', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $dbName = $connection->getDatabaseName();
        $driver = $connection->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $rows = $connection->select(
                'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
                [$dbName, $table, $index]
            );

            return $rows !== [];
        }

        if ($driver === 'sqlite') {
            $rows = $connection->select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                $name = is_object($row) ? ($row->name ?? null) : ($row['name'] ?? null);
                if ($name === $index) {
                    return true;
                }
            }
        }

        return false;
    }
};
