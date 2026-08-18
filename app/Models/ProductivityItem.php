<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $title
 * @property string $priority
 * @property bool $is_done
 * @property \Illuminate\Support\Carbon|null $due_at
 * @property \Illuminate\Support\Carbon|null $done_at
 * @method static \Illuminate\Database\Eloquent\Builder query()
 * @method static self create(array $attributes = [])
 */
class ProductivityItem extends Model
{
    use HasFactory;

    public const TYPES = [
        'task' => 'To-do List',
        'habit' => 'Habit Tracker',
        'planner' => 'Planner',
        'reminder' => 'Reminder',
        'note' => 'Catatan',
    ];

    public const MODULES = [
        'todo' => [
            'type' => 'task',
            'title' => 'To-do List',
            'short' => 'Atur urutan kerja, prioritas, dan progress tugas.',
            'purpose' => 'To-do list berfungsi untuk mengatur urutan kerja, menentukan skala prioritas, serta memantau kemajuan secara jelas.',
            'form_title' => 'Tambah tugas',
            'title_label' => 'Nama tugas',
            'title_placeholder' => 'Contoh: Selesaikan laporan proyek',
            'description_label' => 'Detail tugas',
            'description_placeholder' => 'Tuliskan langkah kerja, checklist, atau konteks tugas',
            'date_label' => 'Deadline',
            'repeat_label' => 'Pengulangan',
        ],
        'habit' => [
            'type' => 'habit',
            'title' => 'Habit Tracker',
            'short' => 'Bangun disiplin harian dan pantau konsistensi.',
            'purpose' => 'Habit tracker berfungsi untuk membangun kedisiplinan harian, memantau konsistensi kerja, dan menjaga energi agar target proyek tercapai dengan lancar.',
            'form_title' => 'Tambah habit',
            'title_label' => 'Nama kebiasaan',
            'title_placeholder' => 'Contoh: Review progres harian',
            'description_label' => 'Ritme kebiasaan',
            'description_placeholder' => 'Tuliskan target harian, indikator konsisten, atau catatan energi',
            'date_label' => 'Target hari ini',
            'repeat_label' => 'Frekuensi',
        ],
        'planner' => [
            'type' => 'planner',
            'title' => 'Planner',
            'short' => 'Rencanakan jadwal, pembagian tugas, dan kemajuan kerja.',
            'purpose' => 'Planner berfungsi untuk merencanakan jadwal, membagi tugas, dan memantau kemajuan kerja secara rapi agar tim bekerja lebih teratur dan tepat waktu.',
            'form_title' => 'Tambah rencana',
            'title_label' => 'Nama rencana',
            'title_placeholder' => 'Contoh: Rencana sprint minggu ini',
            'description_label' => 'Rincian rencana',
            'description_placeholder' => 'Tuliskan jadwal, pembagian tugas, atau target pekerjaan',
            'date_label' => 'Waktu pelaksanaan',
            'repeat_label' => 'Siklus rencana',
        ],
        'reminder' => [
            'type' => 'reminder',
            'title' => 'Reminder',
            'short' => 'Cegah keterlambatan dan jaga fokus kerja.',
            'purpose' => 'Reminder berfungsi untuk mencegah keterlambatan, menjaga fokus kerja, dan memastikan koordinasi tim berjalan lancar.',
            'form_title' => 'Tambah pengingat',
            'title_label' => 'Judul pengingat',
            'title_placeholder' => 'Contoh: Kirim update ke tim',
            'description_label' => 'Catatan pengingat',
            'description_placeholder' => 'Tuliskan hal yang perlu diingat atau pihak yang perlu dihubungi',
            'date_label' => 'Waktu pengingat',
            'repeat_label' => 'Pola pengingat',
        ],
        'notes' => [
            'type' => 'note',
            'title' => 'Catatan',
            'short' => 'Simpan informasi penting dan konteks pekerjaan.',
            'purpose' => 'Catatan berfungsi untuk menyimpan informasi penting, mendokumentasikan keputusan, dan memperjelas konteks pekerjaan agar tim bekerja lebih rapi dan terarah.',
            'form_title' => 'Tambah catatan',
            'title_label' => 'Judul catatan',
            'title_placeholder' => 'Contoh: Keputusan rapat proyek',
            'description_label' => 'Isi catatan',
            'description_placeholder' => 'Tuliskan informasi penting, keputusan, konteks, atau rangkuman pekerjaan',
            'date_label' => 'Tanggal konteks',
            'repeat_label' => 'Kategori',
        ],
    ];

    public const PRIORITIES = [
        'low' => 'Santai',
        'medium' => 'Normal',
        'high' => 'Penting',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'description',
        'priority',
        'due_at',
        'repeat_rule',
        'is_done',
        'done_at',
        'parent_id',
        'assigned_to',
        'estimated_hours',
        'notify_at',
        'snooze_until',
        'is_private',
        'notified_at',
        'sent_to_admin',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'is_done' => 'boolean',
        'done_at' => 'datetime',
        'notify_at' => 'datetime',
        'snooze_until' => 'datetime',
        'notified_at' => 'datetime',
        'sent_to_admin' => 'boolean',
        'estimated_hours' => 'decimal:2',
        'is_private' => 'boolean',
    ];

    public function subtasks()
    {
        return $this->hasMany(Subtask::class, 'productivity_item_id');
    }

    public function habitCompletions()
    {
        return $this->hasMany(HabitCompletion::class, 'productivity_item_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'productivity_item_tag');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'productivity_item_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
