<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Task & Timeline - Tevara</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F7FB] font-sans text-[#1E293B] antialiased min-h-screen">

@php
    $user       = $user ?? session('user');
    $projects   = is_array($projects ?? null) ? $projects : [];
    $overview   = is_array($overview ?? null) ? $overview : [];
    $proposal   = is_array($overview['proposal'] ?? null) ? $overview['proposal'] : [];
    $summary    = is_array($overview['summary'] ?? null) ? $overview['summary'] : [];
    $tasks      = is_array($overview['tasks'] ?? null) ? $overview['tasks'] : [];
    $hasProject = ! empty($proposal);

    $statusMeta = function (string $status): array {
        return match (strtoupper($status)) {
            'TODO'        => ['label' => 'Belum Dikerjakan', 'dot' => 'bg-slate-400',   'pill' => 'bg-slate-100 text-slate-600'],
            'IN_PROGRESS' => ['label' => 'Sedang Dikerjakan', 'dot' => 'bg-[#0B3B82]',  'pill' => 'bg-[#EFF6FF] text-[#0B3B82]'],
            'TESTING'     => ['label' => 'Pengujian',         'dot' => 'bg-[#F59E0B]',  'pill' => 'bg-[#FEF3C7] text-[#B45309]'],
            'DONE'        => ['label' => 'Selesai',           'dot' => 'bg-[#16A34A]',  'pill' => 'bg-[#DCFCE7] text-[#16A34A]'],
            default       => ['label' => \App\Support\StatusLabel::label($status), 'dot' => 'bg-slate-400', 'pill' => 'bg-slate-100 text-slate-600'],
        };
    };

    $pmStatusMeta = function (?string $pmStatus): array {
        return match (strtoupper((string) $pmStatus)) {
            'APPROVED'           => ['label' => 'Disetujui',            'pill' => 'bg-[#DCFCE7] text-[#16A34A]'],
            'NEEDS_IMPROVEMENT'  => ['label' => 'Perlu Perbaikan',       'pill' => 'bg-[#FEE2E2] text-[#B91C1C]'],
            'PENDING'            => ['label' => 'Menunggu Peninjauan',   'pill' => 'bg-[#FEF3C7] text-[#B45309]'],
            default              => ['label' => 'Belum Ditinjau',        'pill' => 'bg-slate-100 text-slate-500'],
        };
    };

    $priorityMeta = function (?string $priority): array {
        return match (strtoupper((string) $priority)) {
            'CRITICAL' => ['label' => 'Kritis',  'pill' => 'bg-[#FEE2E2] text-[#B91C1C]'],
            'HIGH'     => ['label' => 'Tinggi',  'pill' => 'bg-[#FEF3C7] text-[#B45309]'],
            'LOW'      => ['label' => 'Rendah',  'pill' => 'bg-slate-100 text-slate-500'],
            default    => ['label' => 'Sedang',  'pill' => 'bg-[#EFF6FF] text-[#0B3B82]'],
        };
    };

    $columns = [
        ['key' => 'TODO',        'label' => 'Belum Dikerjakan',   'dot' => 'bg-slate-400',  'text' => 'text-slate-500',  'badge' => 'bg-slate-100 text-slate-500'],
        ['key' => 'IN_PROGRESS', 'label' => 'Sedang Dikerjakan',   'dot' => 'bg-[#0B3B82]', 'text' => 'text-[#0B3B82]', 'badge' => 'bg-[#EFF6FF] text-[#0B3B82]'],
        ['key' => 'TESTING',     'label' => 'Pengujian & Peninjauan', 'dot' => 'bg-[#F59E0B]', 'text' => 'text-[#B45309]', 'badge' => 'bg-[#FEF3C7] text-[#B45309]'],
        ['key' => 'DONE',        'label' => 'Selesai',             'dot' => 'bg-[#16A34A]', 'text' => 'text-[#16A34A]', 'badge' => 'bg-[#DCFCE7] text-[#16A34A]'],
    ];

    $usingDemoData = false;

    $groupedTasks = collect($tasks)->groupBy(fn ($task) => strtoupper((string) ($task['status'] ?? 'TODO')));

    $teamMembers = collect($overview['team_members'] ?? []);
    if ($teamMembers->isEmpty()) {
        $teamMembers = collect($tasks)
            ->pluck('assignee')
            ->filter(fn ($assignee) => is_array($assignee) && ! empty($assignee['id']));
    }
    $teamMembers = $teamMembers->unique('id')->values();

    $formatDate = function (?string $date): string {
        if (! $date) {
            return '—';
        }

        try {
            return \Illuminate\Support\Carbon::parse($date)->format('d M Y');
        } catch (\Throwable) {
            return $date;
        }
    };

    $overallProgress = isset($summary['overall_progress'])
        ? (int) round((float) $summary['overall_progress'])
        : (count($tasks) > 0 ? (int) round((float) collect($tasks)->avg('progress_percentage')) : 0);
    $totalProjectTasks = (int) ($summary['total'] ?? count($tasks));
    $taskWeight = $totalProjectTasks > 0 ? round(100 / $totalProjectTasks, 1) : 0;
    $initialTask     = $tasks[0] ?? null;

    $currentProposalId = $proposal['id'] ?? ($proposalId ?? null);
@endphp

<div class="flex min-h-screen">

    {{-- Sidebar --}}
    <x-sidebar active="task-timeline" />

    {{-- ===== MAIN CONTENT ===== --}}
    <main class="flex-1 ml-64 p-8 min-h-screen min-w-0 flex flex-col gap-5 overflow-x-hidden"
          x-data="{
            selectedTask: @js($initialTask),
            note: @js($initialTask['pm_notes'] ?? ''),
            reviewOpen: true,
            taskModal: false,
            projectMenu: false,
            previewModal: false,
            previewUrl: '',
            previewTitle: '',
            selectTask(task) {
                this.selectedTask = task;
                this.note = task.pm_notes ?? '';
                this.reviewOpen = true;
            },
            openPreview(url, title = 'Bukti Pengerjaan') {
                this.previewUrl = url;
                this.previewTitle = title;
                this.previewModal = true;
            },
            isImage(url) {
                if (!url) return false;
                const clean = url.split('?')[0].toLowerCase();
                return clean.match(/\.(jpeg|jpg|png|webp|gif|svg)$/) != null || url.includes('/image/upload/');
            },
            isPdf(url) {
                if (!url) return false;
                const clean = url.split('?')[0].toLowerCase();
                return clean.endsWith('.pdf');
            },
            formatDate(value) {
                if (!value) return '—';
                const d = new Date(value);
                if (isNaN(d.getTime())) return value;
                return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },
            statusLabel(value) {
                const labels = {
                    TODO: 'Belum Dikerjakan',
                    IN_PROGRESS: 'Sedang Dikerjakan',
                    TESTING: 'Pengujian',
                    DONE: 'Selesai',
                };
                return labels[String(value || '').toUpperCase()] || (value || '—');
            },
            getProofUrl() {
                const attach = this.selectedTask?.report_attachment_url;
                if (attach && (attach.startsWith('http://') || attach.startsWith('https://'))) {
                    return attach;
                }
                if (this.selectedTask?.achieved_summary) {
                    const match = this.selectedTask.achieved_summary.match(/(https?:\/\/[^\s]+)/);
                    if (match) return match[0];
                }
                return null;
            },
            isLocalFile() {
                const attach = this.selectedTask?.report_attachment_url;
                return !!attach && !attach.startsWith('http://') && !attach.startsWith('https://');
            },
            isGitHub(url) {
                return !!url && url.includes('github.com');
            },
            isGitLab(url) {
                return !!url && url.includes('gitlab.com');
            },
            isFigma(url) {
                return !!url && url.includes('figma.com');
            },
            isCanva(url) {
                return !!url && url.includes('canva.com');
            }
          }">

        {{-- ── 1. PAGE HEADER ── --}}
        <div>
            <a href="{{ route('pm.task-timeline') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#0B3B82] transition-colors">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                </svg>
                Kembali ke Daftar Proyek
            </a>
        </div>

        @if(session('success') || session('error'))
            <div class="rounded-xl border {{ session('success') ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }} px-4 py-3 text-xs font-semibold" x-data="{ visible: true }" x-show="visible">
                <div class="flex items-center justify-between gap-3">
                    <span>{{ session('success') ?? session('error') }}</span>
                    <button type="button" @click="visible = false" class="text-current/60 hover:text-current">&times;</button>
                </div>
            </div>
        @endif

        @if(!empty($error))
            <div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-xs font-semibold">
                {{ $error }}
            </div>
        @endif
        @if($usingDemoData)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800" role="status">
                Preview data demo — aksi tambah task dan review dinonaktifkan; data ini tidak tersimpan ke backend.
            </div>
        @endif

        <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-100 shadow-sm px-8 py-6 flex items-center justify-between gap-6">
            {{-- gradient dekoratif --}}
            <div class="absolute inset-y-0 right-0 w-1/2 bg-gradient-to-r from-white via-[#EAF3FF] to-[#FFF6E0] opacity-60 pointer-events-none"></div>

            <div class="relative z-10">
                <span class="inline-flex items-center gap-1.5 bg-[#EAF3FF] text-[#0B3B82] text-[10px] font-bold tracking-wide uppercase px-2.5 py-1 rounded-full mb-2.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0B3B82]"></span>
                    Workspace Project Manager
                </span>
                <h1 class="text-2xl font-bold leading-snug text-[#1E293B]">
                    Task &amp; <span class="text-[#FFB800]">Timeline</span>
                </h1>
                <p class="text-sm text-slate-400 mt-1.5">Pantau kemajuan task, review hasil pekerjaan mahasiswa, dan koordinasikan deadline proyek</p>
            </div>
        </div>

        @if(!$hasProject)
            <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs px-8 py-14 text-center">
                <div class="w-12 h-12 rounded-full bg-[#F8FAFC] text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/>
                    </svg>
                </div>
                <h2 class="text-lg font-bold text-[#0B254A]">Belum ada proyek terdaftar</h2>
                <p class="text-sm text-slate-500 mt-2">Task dan timeline akan muncul setelah proyek ditugaskan kepada Anda sebagai Dosen PM.</p>
            </div>
        @else
        {{-- ── 2. PROYEK AKTIF BANNER ── --}}
        <div class="bg-[#0B254A] rounded-2xl px-6 py-5 flex flex-col xl:flex-row xl:items-center gap-5">
            {{-- Ikon --}}
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/>
                </svg>
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap mb-1.5">
                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#F59E0B] text-[#0B254A] text-[9px] font-extrabold tracking-wider uppercase">Proyek PM</span>
                    <span class="text-[10px] font-semibold text-blue-200">{{ $proposal['proposal_code'] ?? '—' }}</span>
                    @if($usingDemoData)
                        <span class="rounded-full bg-white/15 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-amber-200">Demo</span>
                    @endif
                </div>
                <p class="text-white font-extrabold text-sm leading-snug line-clamp-2 break-words" title="{{ $proposal['title'] ?? '—' }}">{{ $proposal['title'] ?? '—' }}</p>
                <div class="flex items-center gap-4 mt-2 text-[11px] text-blue-200 flex-wrap">
                    @if(!empty($proposal['client_name']))
                        <span>Klien: {{ $proposal['client_name'] }}</span>
                        <span>·</span>
                    @endif
                    @if(!empty($proposal['team_size']))
                        <span>Tim: {{ $proposal['team_size'] }} Mahasiswa</span>
                        <span>·</span>
                    @endif
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z"/>
                        </svg>
                        {{ $proposal['category'] ?? 'Tanpa kategori' }}
                    </span>
                    <span>·</span>
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>
                        </svg>
                        {{ $formatDate($proposal['start_date'] ?? null) }} — {{ $formatDate($proposal['target_completion_date'] ?? null) }}
                    </span>
                    <span>·</span>
                    <span class="flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFB800]"></span>
                        Status: {{ \App\Support\StatusLabel::label($proposal['status'] ?? null) }}
                    </span>
                    @if(!empty($proposal['repository_url']))
                        <span>·</span>
                        <a href="{{ $proposal['repository_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-white hover:text-yellow-300 font-semibold underline underline-offset-2 transition-colors">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                            Repository / GitHub
                        </a>
                    @endif
                    @if(!empty($proposal['app_url']))
                        <span>·</span>
                        <a href="{{ $proposal['app_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-white hover:text-yellow-300 font-semibold underline underline-offset-2 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                            Live App / Figma / Demo
                        </a>
                    @endif
                </div>
            </div>

            {{-- Progress ringkas --}}
            <div class="w-full xl:w-48 flex-shrink-0">
                <div class="flex items-center justify-between text-[10px] text-blue-200 mb-1.5">
                    <span class="uppercase tracking-wide">Progress Keseluruhan</span>
                    <span class="font-bold text-white">{{ $overallProgress }}%</span>
                </div>
                <div class="h-2 bg-white/15 rounded-full overflow-hidden">
                    <div class="h-full bg-[#FFB800] rounded-full transition-all duration-500" style="width: {{ $overallProgress }}%"></div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-2 flex-shrink-0 relative">
                <a href="{{ route('pm.task-timeline') }}" class="inline-flex items-center gap-1.5 border border-white/30 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-3 py-2 rounded-xl transition-colors cursor-pointer" title="Kembali ke Daftar Proyek">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                    </svg>
                    <span>Daftar Proyek</span>
                </a>
                <button type="button" @click="taskModal = true" @disabled($usingDemoData) class="inline-flex items-center gap-1.5 bg-[#F59E0B] hover:bg-yellow-400 text-[#0B254A] text-xs font-extrabold px-4 py-2 rounded-xl transition-colors cursor-pointer disabled:cursor-not-allowed disabled:opacity-60">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Tambah Task
                </button>
                <button type="button" @click="projectMenu = !projectMenu" class="inline-flex items-center gap-1.5 border border-white/30 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                    </svg>
                    Ganti Proyek
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                    </svg>
                </button>

                <div x-show="projectMenu" x-cloak @click.outside="projectMenu = false" class="absolute top-full mt-2 right-0 z-30 w-80 rounded-xl bg-white p-2 shadow-xl ring-1 ring-slate-200">
                    <p class="px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Proyek</p>
                    @foreach($projects as $project)
                        <a href="{{ route('pm.task-timeline', ['proposal_id' => $project['id'] ?? '']) }}"
                           class="block rounded-lg px-2.5 py-2 hover:bg-[#F8FAFC] transition-colors {{ (string) ($project['id'] ?? '') === (string) $currentProposalId ? 'bg-[#EAF3FF]' : '' }}">
                            <p class="text-xs font-semibold text-[#1E293B] leading-snug truncate">{{ $project['title'] ?? '—' }}</p>
                            <p class="text-[10px] text-slate-400 mt-0.5 truncate">
                                {{ $project['client_name'] ?? '—' }} · {{ \App\Support\StatusLabel::label($project['status'] ?? null) }} · {{ (int) ($project['progress'] ?? 0) }}%
                            </p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ── 3. STAT CARDS ── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat-card label="Total Task" :value="$summary['total'] ?? count($tasks)" sub="Task pada proyek ini" color="#0B3B82" icon="folder" />
            <x-stat-card label="Perlu Peninjauan" :value="$summary['pending_review'] ?? $groupedTasks->get('TESTING', collect())->count()" sub="Menunggu peninjauan PM" color="#F59E0B" icon="clock-file" />
            <x-stat-card label="Sedang Berjalan" :value="$groupedTasks->get('IN_PROGRESS', collect())->count() + $groupedTasks->get('TESTING', collect())->count()" sub="Aktif dikerjakan tim" color="#6366F1" icon="play" />
            <x-stat-card label="Task Selesai" :value="$groupedTasks->get('DONE', collect())->count()" sub="Telah disetujui PM" color="#16A34A" icon="check" />
        </div>

        {{-- ── 4. KANBAN BOARD ── --}}
        @if(empty($tasks))
            <div class="bg-white rounded-2xl border border-slate-100 shadow-2xs px-8 py-14 text-center">
                <div class="w-12 h-12 rounded-full bg-[#F8FAFC] text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/>
                    </svg>
                </div>
                <h2 class="text-lg font-bold text-[#0B254A]">Belum ada task pada proyek ini</h2>
                <p class="text-sm text-slate-500 mt-2">Tambahkan task pertama agar timeline pengerjaan tim mulai terbentuk.</p>
                <button type="button" @click="taskModal = true" class="mt-4 inline-flex items-center gap-1.5 bg-[#0B3B82] text-white text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-[#082a5c] transition-colors">
                    Tambah Task Pertama
                </button>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
                @foreach($columns as $column)
                    @php $columnTasks = $groupedTasks->get($column['key'], collect()); @endphp
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $column['dot'] }} inline-block"></span>
                            <span class="text-xs font-extrabold {{ $column['text'] }} uppercase tracking-wide">{{ $column['label'] }}</span>
                            <span class="ml-auto text-[10px] font-bold {{ $column['badge'] }} px-2 py-0.5 rounded-full">{{ $columnTasks->count() }}</span>
                        </div>

                        @forelse($columnTasks as $task)
                            @php
                                $taskStatus  = $statusMeta((string) ($task['status'] ?? 'TODO'));
                                $pmStatus    = $pmStatusMeta($task['pm_status'] ?? null);
                                $priority    = $priorityMeta($task['priority'] ?? null);
                                $taskProgress = (int) round((float) ($task['progress_percentage'] ?? 0));
                                $assignee    = is_array($task['assignee'] ?? null) ? $task['assignee'] : null;
                                $initials    = $assignee
                                    ? collect(explode(' ', trim((string) ($assignee['name'] ?? 'U'))))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')
                                    : '—';
                            @endphp
                            <button type="button"
                                    @click="selectTask(@js($task))"
                                    :class="selectedTask?.id === {{ (int) ($task['id'] ?? 0) }}
                                        ? 'border-slate-300 shadow-md border-l-4 border-l-[#2563EB] -translate-y-0.5'
                                        : 'border-slate-200/80 hover:border-slate-300 hover:shadow-xs'"
                                    class="w-full text-left bg-white rounded-xl border p-4 transition-all duration-150 cursor-pointer relative">
                                <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $priority['pill'] }}">{{ $priority['label'] }}</span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $pmStatus['pill'] }}">{{ $pmStatus['label'] }}</span>
                                </div>

                                <p class="text-[13px] font-bold text-[#0B254A] leading-tight mb-2.5">{{ $task['title'] ?? '—' }}</p>

                                <div class="flex items-center gap-1.5 text-[10px] text-slate-400 mb-2.5">
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>
                                    </svg> Tenggat: 
                                    {{ $formatDate($task['due_date'] ?? null) }}
                                </div>

                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[10px] text-slate-400">Progres Capaian</span>
                                    <span class="text-[10px] font-bold {{ $taskProgress >= 100 ? 'text-[#16A34A]' : 'text-[#2563EB]' }}">{{ $taskProgress }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mb-3">
                                    <div class="h-full {{ $taskProgress >= 100 ? 'bg-[#16A34A]' : 'bg-[#2563EB]' }} rounded-full" style="width: {{ max(0, min(100, $taskProgress)) }}%"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div class="w-6 h-6 rounded-full bg-[#0B254A] text-white flex items-center justify-center text-[9px] font-bold flex-shrink-0">
                                            {{ mb_strtoupper($initials) }}
                                        </div>
                                        <span class="text-[11px] text-slate-500 font-medium truncate">{{ $assignee['name'] ?? 'Belum ditugaskan' }}</span>
                                    </div>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $taskStatus['pill'] }}">{{ $taskStatus['label'] }}</span>
                                </div>
                            </button>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 bg-white/60 px-4 py-8 text-center">
                                <p class="text-[11px] text-slate-400">Tidak ada task</p>
                            </div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        @endif

        {{-- ── 5. TASK DETAIL & REVIEW PANEL ── --}}
        <div
            x-show="selectedTask && reviewOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1.5">
                        <svg class="w-4 h-4 text-[#2563EB] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                        </svg>
                        <p class="text-sm font-extrabold text-[#0B254A] truncate" x-text="selectedTask?.title ?? 'Pilih task'"></p>
                    </div>
                    <div class="flex items-center gap-4 text-[11px] text-slate-400 flex-wrap">
                        <span class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                            </svg>
                            Mahasiswa: <strong class="text-slate-600" x-text="selectedTask?.assignee?.name ?? 'Belum ditugaskan'"></strong>
                            <span x-show="selectedTask?.assignee?.nim" x-text="'(' + (selectedTask?.assignee?.nim ?? '') + ')'"></span>
                        </span>
                        <span>·</span>
                        <span class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>
                            </svg>
                            Tenggat: <strong class="text-slate-600" x-text="formatDate(selectedTask?.due_date)"></strong>
                        </span>
                        <span>·</span>
                        <span class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                            </svg>
                            Ditinjau: <strong class="text-slate-600" x-text="formatDate(selectedTask?.pm_reviewed_at)"></strong>
                        </span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="reviewOpen = false"
                    class="inline-flex items-center gap-1.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 text-[11px] font-semibold px-3 py-1.5 rounded-lg transition-colors cursor-pointer flex-shrink-0"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5"/>
                    </svg>
                    Sembunyikan Panel
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                {{-- LEFT: Detail Task --}}
                <div class="px-6 py-5 space-y-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/>
                        </svg>
                        <p class="text-[13px] font-extrabold text-[#0B254A]">Laporan Pekerjaan Mahasiswa</p>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Progress</p>
                            <p class="text-xl font-extrabold text-[#0B254A]" x-text="(selectedTask?.progress_percentage ?? 0) + '%'"></p>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-semibold px-2.5 py-1 rounded-full bg-[#EFF6FF] text-[#0B3B82] inline-block mb-1" x-text="statusLabel(selectedTask?.status)"></span>
                            <p class="text-[10px] text-slate-400 font-medium">Bobot: <strong class="text-[#0B3B82] font-bold">{{ $taskWeight }}%</strong> dari proyek</p>
                        </div>
                    </div>

                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-[#2563EB] rounded-full transition-all duration-500" :style="'width: ' + Math.max(0, Math.min(100, selectedTask?.progress_percentage ?? 0)) + '%'"></div>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1">Ringkasan Capaian</p>
                        <p class="text-xs text-slate-600 leading-relaxed bg-[#F8FAFC] border border-slate-100 rounded-xl p-3.5" x-text="selectedTask?.achieved_summary || 'Mahasiswa belum mengisi ringkasan capaian.'"></p>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1">Kendala</p>
                        <p class="text-xs text-slate-600 leading-relaxed bg-[#F8FAFC] border border-slate-100 rounded-xl p-3.5" x-text="selectedTask?.blockers_summary || 'Tidak ada kendala yang dilaporkan.'"></p>
                    </div>

                    {{-- Bukti Pengerjaan Mahasiswa --}}
                    <div class="border-t border-slate-100 pt-3 space-y-2.5">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Bukti Pengerjaan / Hasil Kerja</p>

                        {{-- Tautan Repositori / Demo / Figma (URL dari report_attachment_url atau teks capaian) --}}
                        <template x-if="getProofUrl()">
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/90 bg-white hover:border-slate-300 transition-all shadow-2xs group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center flex-shrink-0 group-hover:bg-[#0B254A] group-hover:text-white transition-colors">
                                        <template x-if="isGitHub(getProofUrl())">
                                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                                        </template>
                                        <template x-if="isGitLab(getProofUrl())">
                                            <svg class="w-4 h-4 fill-current text-[#FC6D26]" viewBox="0 0 24 24"><path d="m23.6 9.593-1.84-5.666a.88.88 0 0 0-1.674 0l-1.84 5.666H5.754l-1.84-5.666a.88.88 0 0 0-1.674 0L.4 9.593a1.76 1.76 0 0 0 .64 1.968l10.428 7.576a.88.88 0 0 0 1.064 0l10.428-7.576a1.76 1.76 0 0 0 .64-1.968"/></svg>
                                        </template>
                                        <template x-if="isFigma(getProofUrl())">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none"><path d="M8 24c2.208 0 4-1.792 4-4v-4H8c-2.208 0-4 1.792-4 4s1.792 4 4 4z" fill="#0ACF83"/><path d="M4 12c0-2.208 1.792-4 4-4h4v8H8c-2.208 0-4-1.792-4-4z" fill="#A259FF"/><path d="M4 4c0-2.208 1.792-4 4-4h4v8H8C5.792 8 4 6.208 4 4z" fill="#F24E1E"/><path d="M12 0h4c2.208 0 4 1.792 4 4s-1.792 4-4 4h-4V0z" fill="#FF7262"/><path d="M20 12c0 2.208-1.792 4-4 4s-4-1.792-4-4 1.792-4 4-4 4 1.792 4 4z" fill="#1ABCFE"/></svg>
                                        </template>
                                        <template x-if="isCanva(getProofUrl())">
                                            <span class="text-xs font-black text-[#00C4CC]">C</span>
                                        </template>
                                        <template x-if="!isGitHub(getProofUrl()) && !isGitLab(getProofUrl()) && !isFigma(getProofUrl()) && !isCanva(getProofUrl())">
                                            <template x-if="isImage(getProofUrl())">
                                                <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                                            </template>
                                            <template x-if="!isImage(getProofUrl())">
                                                <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                                            </template>
                                        </template>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-[#0B254A] truncate"
                                           x-text="isGitHub(getProofUrl()) ? 'Repository / PR GitHub' : (isGitLab(getProofUrl()) ? 'Repository GitLab' : (isFigma(getProofUrl()) ? 'Desain Figma' : (isCanva(getProofUrl()) ? 'Desain Canva' : (isImage(getProofUrl()) ? 'Foto / Screenshot Bukti' : 'Tautan Bukti Pengerjaan'))))"></p>
                                        <p class="text-[11px] text-slate-400 truncate max-w-[220px]" x-text="getProofUrl()"></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <template x-if="isImage(getProofUrl()) || isPdf(getProofUrl())">
                                        <button type="button"
                                                @click="openPreview(getProofUrl(), isGitHub(getProofUrl()) ? 'Repository / PR GitHub' : (isFigma(getProofUrl()) ? 'Desain Figma' : (isImage(getProofUrl()) ? 'Foto / Screenshot Bukti' : 'Bukti Pengerjaan')))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-[#2563EB] bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                            Lihat Bukti
                                        </button>
                                    </template>
                                    <a :href="getProofUrl()" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:text-[#2563EB] bg-slate-50 hover:bg-blue-50 rounded-lg transition-colors">
                                        Buka Link
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    </a>
                                </div>
                            </div>
                        </template>

                        {{-- File Lampiran Fisik (jika di-upload sebagai file lokal) --}}
                        <template x-if="isLocalFile()">
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/90 bg-white hover:border-slate-300 transition-all shadow-2xs group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center flex-shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-[#0B254A]">Berkas Lampiran Laporan</p>
                                        <p class="text-[11px] text-slate-400 truncate max-w-[200px]" x-text="selectedTask?.report_attachment_url"></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <button type="button"
                                            @click="openPreview('/storage/' + selectedTask?.report_attachment_url, 'Berkas Lampiran')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-[#2563EB] bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors cursor-pointer">
                                        Lihat Bukti
                                    </button>
                                    <a :href="'/storage/' + selectedTask?.report_attachment_url" target="_blank" download
                                       class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:text-[#2563EB] bg-slate-50 hover:bg-blue-50 rounded-lg transition-colors">
                                        Unduh
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    </a>
                                </div>
                            </div>
                        </template>

                        {{-- Kosong / Belum ada bukti --}}
                        <template x-if="!getProofUrl() && !isLocalFile()">
                            <p class="text-xs text-slate-400 italic bg-[#F8FAFC] border border-slate-100 rounded-xl p-3">
                                Mahasiswa belum mencantumkan tautan repository (GitHub/Figma) atau berkas lampiran.
                            </p>
                        </template>
                    </div>
                </div>

                {{-- RIGHT: Form Evaluasi PM --}}
                <div class="px-6 py-5">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/>
                        </svg>
                        <p class="text-[13px] font-extrabold text-[#0B254A]">Form Evaluasi Project Manager</p>
                    </div>

                    <form method="POST"
                          :action="'{{ url('/pm/proposals/' . ($currentProposalId ?? 0) . '/tasks') }}/' + (selectedTask?.id ?? 0) + '/review'"
                          class="space-y-4">
                        @csrf

                        {{-- Bukti Pengerjaan Quick Links di Form Review --}}
                        <div class="bg-[#F8FAFC] border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Bukti Pengerjaan Mahasiswa</span>
                                <template x-if="getProofUrl() || selectedTask?.report_attachment_url">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                        Siap diperiksa
                                    </span>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <template x-if="getProofUrl()">
                                    <div class="inline-flex items-center gap-1.5 p-1 bg-white border border-slate-200 rounded-lg shadow-2xs">
                                        <template x-if="isImage(getProofUrl()) || isPdf(getProofUrl())">
                                            <button type="button"
                                                    @click="openPreview(getProofUrl(), isGitHub(getProofUrl()) ? 'Repository / PR GitHub' : (isFigma(getProofUrl()) ? 'Desain Figma' : (isImage(getProofUrl()) ? 'Foto / Screenshot Bukti' : 'Bukti Pengerjaan')))"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-[#2563EB] bg-blue-50 hover:bg-blue-100 rounded-md transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                                <span>Lihat Bukti</span>
                                            </button>
                                        </template>
                                        <a :href="getProofUrl()" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:text-[#2563EB] hover:bg-slate-50 rounded-md transition-colors">
                                            <template x-if="isGitHub(getProofUrl())">
                                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                                            </template>
                                            <template x-if="!isGitHub(getProofUrl())">
                                                <svg class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                            </template>
                                            <span x-text="isGitHub(getProofUrl()) ? 'GitHub' : (isFigma(getProofUrl()) ? 'Figma' : (isCanva(getProofUrl()) ? 'Canva' : 'Buka Link'))"></span>
                                            <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                        </a>
                                    </div>
                                </template>
                                <template x-if="selectedTask?.report_attachment_url">
                                    <a :href="selectedTask?.report_attachment_url" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-[#0B254A] hover:bg-slate-50 hover:border-slate-300 transition-colors shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                        <span>Lihat Lampiran</span>
                                        <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    </a>
                                </template>
                                <template x-if="!getProofUrl() && !selectedTask?.report_attachment_url">
                                    <span class="text-[11px] text-slate-400 italic">Tidak ada tautan/lampiran bukti yang dilampirkan mahasiswa.</span>
                                </template>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="pm-note" class="text-xs font-bold text-[#0B254A]">Catatan Peninjauan &amp; Arahan PM:</label>
                                <span class="text-[10px] text-slate-400">Maks. 500 karakter</span>
                            </div>
                            <textarea
                                id="pm-note"
                                name="note"
                                x-model="note"
                                rows="6"
                                maxlength="500"
                                @disabled($usingDemoData)
                                placeholder="Tulis arahan perbaikan atau catatan persetujuan untuk mahasiswa..."
                                class="w-full text-xs text-slate-600 bg-[#F8FAFC] border border-slate-200 rounded-xl p-3.5 focus:outline-none focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB]/20 resize-none placeholder:text-slate-300 leading-relaxed transition"
                            ></textarea>
                        </div>

                        <div class="flex flex-col gap-2.5">
                            <button
                                type="submit"
                                name="decision"
                                value="revision"
                                @disabled($usingDemoData)
                                class="w-full flex items-center justify-center gap-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold py-2.5 rounded-xl transition-colors cursor-pointer disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>
                                </svg>
                                Minta Revisi
                            </button>
                            <button
                                type="submit"
                                name="decision"
                                value="approve"
                                @disabled($usingDemoData)
                                class="w-full flex items-center justify-center gap-2 bg-[#0B254A] hover:bg-[#0d2f5e] text-white text-xs font-extrabold py-2.5 rounded-xl transition-colors cursor-pointer disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                                Setujui Task (Approve)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if(!$usingDemoData)
        {{-- ── 6. MODAL TAMBAH TASK ── --}}
        <div x-show="taskModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B254A]/30 p-4" @keydown.escape.window="taskModal = false">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl" @click.outside="taskModal = false">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#2563EB]">Task baru</p>
                        <h2 class="text-lg font-extrabold text-[#0B254A]">Tambah Task Proyek</h2>
                    </div>
                    <button type="button" @click="taskModal = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-50">&times;</button>
                </div>
                <form method="POST" action="{{ route('pm.task.store', ['proposal' => $currentProposalId ?? 0]) }}" class="space-y-4">
                    @csrf
                    <label class="block text-xs font-bold text-slate-600">Nama task
                        <input name="title" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none" placeholder="Contoh: Integrasi API pembayaran">
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-xs font-bold text-slate-600">Deadline
                            <input type="date" name="due_date" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none">
                        </label>
                        <label class="block text-xs font-bold text-slate-600">Prioritas
                            <select name="priority" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none">
                                <option value="LOW">Rendah</option>
                                <option value="MEDIUM" selected>Sedang</option>
                                <option value="HIGH">Tinggi</option>
                                <option value="CRITICAL">Kritis</option>
                            </select>
                        </label>
                    </div>
                    <label class="block text-xs font-bold text-slate-600">PIC Mahasiswa
                        <select name="assigned_student_id" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none">
                            <option value="">Belum ditentukan</option>
                            @foreach($teamMembers as $member)
                                <option value="{{ $member['id'] }}">{{ $member['name'] }}{{ !empty($member['nim']) ? ' · ' . $member['nim'] : '' }}{{ !empty($member['role']) ? ' (' . $member['role'] . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="taskModal = false" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#0B254A] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-[#123b6e]">Simpan Task</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- ── 7. MODAL PREVIEW BUKTI & DOWNLOAD ── --}}
        <div x-show="previewModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B254A]/70 backdrop-blur-xs p-4 sm:p-6"
             @keydown.escape.window="previewModal = false">
            <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-white shadow-2xl flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150"
                 @click.outside="previewModal = false">
                {{-- Header Modal --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                    <div class="min-w-0 pr-4">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#2563EB]">Preview Bukti Pengerjaan</span>
                        <h3 class="text-sm font-extrabold text-[#0B254A] truncate" x-text="previewTitle || selectedTask?.title || 'Bukti Tugas'"></h3>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        {{-- Tombol Download / Buka Asli --}}
                        <a :href="previewUrl" target="_blank" download
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:text-[#2563EB] hover:border-slate-300 transition-colors shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                            <span>Download / Unduh</span>
                        </a>
                        <a :href="previewUrl" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#0B254A] text-white hover:bg-[#123b6e] transition-colors shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                            <span>Tab Baru</span>
                        </a>
                        <button type="button" @click="previewModal = false" class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Body Preview --}}
                <div class="flex-1 overflow-auto p-4 sm:p-6 bg-slate-900/5 flex items-center justify-center min-h-[360px] max-h-[70vh]">
                    <template x-if="isImage(previewUrl)">
                        <img :src="previewUrl" alt="Bukti Pengerjaan" class="max-h-[65vh] w-auto max-w-full rounded-lg object-contain shadow-md bg-white">
                    </template>
                    <template x-if="isPdf(previewUrl)">
                        <iframe :src="previewUrl" class="w-full h-[65vh] rounded-lg border border-slate-200 bg-white" title="PDF Preview"></iframe>
                    </template>
                    <template x-if="!isImage(previewUrl) && !isPdf(previewUrl)">
                        <div class="text-center p-8 bg-white rounded-xl border border-slate-200 max-w-md shadow-sm">
                            <div class="w-12 h-12 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                            </div>
                            <h4 class="text-sm font-bold text-[#0B254A] mb-1">Tautan Eksternal</h4>
                            <p class="text-xs text-slate-500 mb-4 break-all" x-text="previewUrl"></p>
                            <a :href="previewUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#0B254A] text-white hover:bg-[#123b6e] transition-colors">
                                Kunjungi Tautan
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                            </a>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        @endif

    </main>

</div>

</body>
</html>
