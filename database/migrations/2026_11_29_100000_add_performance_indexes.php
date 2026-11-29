<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add indexes for the hottest query patterns:
 *
 * - records & reports are always queried per server, filtered by label
 *   and ordered by time (Server::lastRecord / lastRecords,
 *   AgentScheduler::lastReportOf) but had no server_id index at all.
 * - report_summaries / status_changes / notifications are queried per
 *   server but had no server_id index.
 *
 * The standalone "label" indexes are superseded by the composite
 * (server_id, label, time) indexes and are dropped.
 */
class AddPerformanceIndexes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // WHERE server_id = ? AND label = ? ORDER BY time (desc/asc)
        Schema::table('records', function (Blueprint $table) {
            $table->index(["server_id", "label", "time"]);
            $table->dropIndex(["label"]);
        });

        // AgentScheduler::lastReportOf: server_id + label + time
        Schema::table('reports', function (Blueprint $table) {
            $table->index(["server_id", "label", "time"]);
            $table->dropIndex(["label"]);
        });

        // Server::lastSummary: WHERE server_id = ? ORDER BY id DESC
        Schema::table('report_summaries', function (Blueprint $table) {
            $table->index("server_id");
        });

        // Server::lastChange / lastChanges: WHERE server_id = ? ORDER BY time DESC
        Schema::table('status_changes', function (Blueprint $table) {
            $table->index(["server_id", "time"]);
        });

        // Notification::findForServer: WHERE server_id = ? AND created_at > ?
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(["server_id", "created_at"]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('records', function (Blueprint $table) {
            $table->dropIndex(["server_id", "label", "time"]);
            $table->index("label");
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(["server_id", "label", "time"]);
            $table->index("label");
        });

        Schema::table('report_summaries', function (Blueprint $table) {
            $table->dropIndex(["server_id"]);
        });

        Schema::table('status_changes', function (Blueprint $table) {
            $table->dropIndex(["server_id", "time"]);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(["server_id", "created_at"]);
        });
    }
}
