<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Modify users table
        $this->modifyUsersTable();
        
        // Step 2: Create anggota table
        $this->createAnggotaTable();
        
        // Step 3: Create simpanan table
        $this->createSimpananTable();
        
        // Step 4: Create pinjaman table
        $this->createPinjamanTable();
        
        // Step 5: Create angsuran table
        $this->createAngsuranTable();
        
        // Step 6: Create laporan table
        $this->createLaporanTable();
    }

    /**
     * Modify users table
     */
    private function modifyUsersTable(): void
    {
        // Drop kolom name yang tidak dipakai
        if (Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('name');
            });
        }

        // Rename primary key dari id ke id_user
        if (Schema::hasColumn('users', 'id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('id', 'id_user');
            });
        }

        // Add kolom baru untuk koperasi
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nama')) {
                $table->string('nama', 100)->after('id_user');
            }
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 50)->unique()->after('nama');
            }
            if (!Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'foto_profil')) {
                $table->string('foto_profil', 255)->nullable()->after('no_hp')
                      ->comment('Path atau URL foto profil user');
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['supervisor', 'penanggung_jawab', 'anggota'])
                      ->after('foto_profil')
                      ->comment('supervisor=Dewan Pengawas, penanggung_jawab=Bendahara, anggota=Member');
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->enum('status', ['active', 'inactive', 'suspended'])
                      ->default('active')
                      ->after('role')
                      ->comment('Status aktif user');
            }
        });

        // Add indexes untuk performa query
        Schema::table('users', function (Blueprint $table) {
            $table->index('username', 'users_username_index');
            $table->index('role', 'users_role_index');
            $table->index('status', 'users_status_index');
        });
    }

    /**
     * Create anggota table
     */
    private function createAnggotaTable(): void
    {
        Schema::create('anggota', function (Blueprint $table) {
            $table->id('id_anggota');
            $table->unsignedBigInteger('id_user')->unique()->comment('FK ke users - one user one anggota');
            $table->string('no_anggota', 20)->unique()->comment('Nomor identitas anggota unik');
            $table->text('alamat')->nullable()->comment('Alamat lengkap anggota');
            $table->date('tanggal_daftar')->comment('Tanggal pendaftaran sebagai anggota');
            $table->enum('status_keanggotaan', ['aktif', 'non_aktif', 'keluar'])
                  ->default('aktif')
                  ->comment('Status keanggotaan koperasi');
            
            // Audit trail
            $table->unsignedBigInteger('created_by')->nullable()->comment('ID Supervisor yang mendaftarkan');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('ID Supervisor yang update terakhir');
            
            $table->timestamps();

            // Foreign key ke users
            $table->foreign('id_user', 'anggota_id_user_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
            
            // Foreign key untuk audit trail
            $table->foreign('created_by', 'anggota_created_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            $table->foreign('updated_by', 'anggota_updated_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            // Indexes
            $table->index('no_anggota', 'anggota_no_anggota_index');
            $table->index('tanggal_daftar', 'anggota_tanggal_daftar_index');
            $table->index('status_keanggotaan', 'anggota_status_keanggotaan_index');
        });
    }

    /**
     * Create simpanan table
     */
    private function createSimpananTable(): void
    {
        Schema::create('simpanan', function (Blueprint $table) {
            $table->id('id_simpanan');
            $table->unsignedBigInteger('id_anggota')->comment('FK ke anggota');
            $table->enum('jenis_simpanan', ['pokok', 'bulanan'])
                  ->comment('pokok=Simpanan Pokok (dibayar sekali), bulanan=Simpanan Wajib Bulanan');
            $table->decimal('jumlah', 12, 2)->comment('Jumlah simpanan dalam rupiah');
            $table->date('tanggal_simpan')->comment('Tanggal transaksi simpanan');
            $table->string('bukti_transaksi', 255)->nullable()->comment('Path file bukti transaksi (optional)');
            $table->text('keterangan')->nullable()->comment('Catatan tambahan');
            
            // Audit trail
            $table->unsignedBigInteger('created_by')->nullable()->comment('ID Penanggung Jawab yang input');
            
            $table->timestamps();

            // Foreign key ke anggota
            $table->foreign('id_anggota', 'simpanan_id_anggota_foreign')
                  ->references('id_anggota')
                  ->on('anggota')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
            
            // Foreign key untuk audit trail
            $table->foreign('created_by', 'simpanan_created_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            // Indexes untuk query performa
            $table->index('id_anggota', 'simpanan_id_anggota_index');
            $table->index('jenis_simpanan', 'simpanan_jenis_index');
            $table->index('tanggal_simpan', 'simpanan_tanggal_index');
            $table->index(['id_anggota', 'jenis_simpanan'], 'simpanan_anggota_jenis_index');
        });
    }

    /**
     * Create pinjaman table
     */
    private function createPinjamanTable(): void
    {
        Schema::create('pinjaman', function (Blueprint $table) {
            $table->id('id_pinjaman');
            $table->unsignedBigInteger('id_anggota')->comment('FK ke anggota');
            $table->string('no_pinjaman', 30)->unique()->comment('Nomor identitas pinjaman unik');
            $table->decimal('jumlah_pinjaman', 12, 2)->comment('Total pinjaman dalam rupiah');
            $table->integer('tenor_bulan')->default(12)->comment('Jangka waktu pinjaman dalam bulan');
            $table->decimal('bunga_persen', 5, 2)->default(0)->comment('Persentase bunga per tahun');
            $table->date('tanggal_pengajuan')->comment('Tanggal pengajuan pinjaman');
            $table->enum('status', [
                'menunggu_konfirmasi',
                'disetujui',
                'ditolak',
                'berjalan',
                'lunas'
            ])->default('menunggu_konfirmasi')->comment('Status pinjaman');
            $table->text('keterangan')->nullable()->comment('Alasan reject atau catatan approval');
            
            // Approval tracking
            $table->date('tgl_disetujui')->nullable()->comment('Tanggal disetujui/ditolak');
            $table->unsignedBigInteger('approved_by')->nullable()->comment('ID Penanggung Jawab yang approve/reject');
            $table->timestamp('approved_at')->nullable()->comment('Waktu approval/reject');
            
            $table->timestamps();

            // Foreign key ke anggota
            $table->foreign('id_anggota', 'pinjaman_id_anggota_foreign')
                  ->references('id_anggota')
                  ->on('anggota')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
            
            // Foreign key untuk approval tracking
            $table->foreign('approved_by', 'pinjaman_approved_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            // Indexes
            $table->index('id_anggota', 'pinjaman_id_anggota_index');
            $table->index('no_pinjaman', 'pinjaman_no_pinjaman_index');
            $table->index('status', 'pinjaman_status_index');
            $table->index('tanggal_pengajuan', 'pinjaman_tanggal_pengajuan_index');
            $table->index('approved_by', 'pinjaman_approved_by_index');
        });
    }

    /**
     * Create angsuran table
     */
    private function createAngsuranTable(): void
    {
        Schema::create('angsuran', function (Blueprint $table) {
            $table->id('id_angsuran');
            $table->unsignedBigInteger('id_pinjaman')->comment('FK ke pinjaman');
            $table->integer('angsuran_ke')->comment('Angsuran ke berapa (1, 2, 3, dst)');
            $table->decimal('jumlah_bayar', 12, 2)->comment('Jumlah pembayaran angsuran ini');
            $table->date('tanggal_bayar')->comment('Tanggal pembayaran angsuran');
            $table->date('tanggal_jatuh_tempo')->nullable()->comment('Tanggal jatuh tempo angsuran');
            $table->decimal('sisa_hutang', 12, 2)->comment('Sisa hutang setelah bayar angsuran ini');
            $table->text('keterangan')->nullable()->comment('Catatan pembayaran');
            
            // Verification tracking
            $table->unsignedBigInteger('verified_by')->nullable()->comment('ID Penanggung Jawab yang verifikasi');
            $table->timestamp('verified_at')->nullable()->comment('Waktu verifikasi');
            
            $table->timestamps();

            // Foreign key ke pinjaman
            $table->foreign('id_pinjaman', 'angsuran_id_pinjaman_foreign')
                  ->references('id_pinjaman')
                  ->on('pinjaman')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
            
            // Foreign key untuk verification tracking
            $table->foreign('verified_by', 'angsuran_verified_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            // Indexes
            $table->index('id_pinjaman', 'angsuran_id_pinjaman_index');
            $table->index('tanggal_bayar', 'angsuran_tanggal_bayar_index');
            $table->index('tanggal_jatuh_tempo', 'angsuran_tanggal_jatuh_tempo_index');
            $table->index('verified_by', 'angsuran_verified_by_index');
            
            // Unique constraint untuk prevent duplikat angsuran
            $table->unique(['id_pinjaman', 'angsuran_ke'], 'angsuran_pinjaman_ke_unique');
        });
    }

    /**
     * Create laporan table
     */
    private function createLaporanTable(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->unsignedBigInteger('id_user')->comment('ID Penanggung Jawab yang buat laporan');
            $table->string('periode', 20)->comment('Format: 2025-01 (bulanan), 2025-Q1 (triwulan), 2025 (tahunan)');
            $table->string('judul', 200)->comment('Judul laporan');
            $table->text('isi_laporan')->comment('Konten laporan dalam format JSON atau HTML');
            $table->date('tanggal_buat')->comment('Tanggal pembuatan laporan');
            $table->enum('jenis_laporan', ['bulanan', 'triwulan', 'tahunan'])
                  ->default('bulanan')
                  ->comment('Jenis laporan berdasarkan periode');
            $table->enum('status', ['draft', 'published'])
                  ->default('draft')
                  ->comment('Status publikasi laporan');
            $table->string('file_pdf', 255)->nullable()->comment('Path file PDF laporan (jika di-generate)');
            
            // Publish tracking
            $table->unsignedBigInteger('published_by')->nullable()->comment('ID user yang publish (bisa Supervisor/PJ)');
            $table->timestamp('published_at')->nullable()->comment('Waktu publish laporan');
            
            $table->timestamps();

            // Foreign key ke users (pembuat laporan)
            $table->foreign('id_user', 'laporan_id_user_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
            
            // Foreign key untuk publish tracking
            $table->foreign('published_by', 'laporan_published_by_foreign')
                  ->references('id_user')
                  ->on('users')
                  ->onDelete('set null')
                  ->onUpdate('cascade');
            
            // Indexes
            $table->index('id_user', 'laporan_id_user_index');
            $table->index('periode', 'laporan_periode_index');
            $table->index('jenis_laporan', 'laporan_jenis_index');
            $table->index('status', 'laporan_status_index');
            $table->index('tanggal_buat', 'laporan_tanggal_buat_index');
            
            // Unique constraint untuk prevent duplikat laporan per periode
            $table->unique(['periode', 'jenis_laporan'], 'laporan_periode_jenis_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop tables in reverse order (karena foreign key constraints)
        Schema::dropIfExists('laporan');
        Schema::dropIfExists('angsuran');
        Schema::dropIfExists('pinjaman');
        Schema::dropIfExists('simpanan');
        Schema::dropIfExists('anggota');
        
        // Revert users table modifications
        Schema::table('users', function (Blueprint $table) {
            // Drop indexes
            if (Schema::hasIndex('users', 'users_username_index')) {
                $table->dropIndex('users_username_index');
            }
            if (Schema::hasIndex('users', 'users_role_index')) {
                $table->dropIndex('users_role_index');
            }
            if (Schema::hasIndex('users', 'users_status_index')) {
                $table->dropIndex('users_status_index');
            }
            
            // Drop kolom yang ditambahkan
            $columns = ['nama', 'username', 'no_hp', 'foto_profil', 'role', 'status'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        
        // Rename id_user back to id
        if (Schema::hasColumn('users', 'id_user')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('id_user', 'id');
            });
        }
        
        // Re-add name column
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'name')) {
                $table->string('name')->after('id');
            }
        });
    }
};
