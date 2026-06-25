@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-10 text-center md:text-left">
        <h1 class="font-display text-3xl font-bold text-gray-900 dark:text-white mb-3">Riwayat Pemindaian</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">Lacak histori verifikasi teks yang pernah Anda lakukan di sesi browser ini.</p>
    </div>

    <div id="history-container" class="relative border-l-2 border-gray-200 dark:border-gray-800 ml-4 space-y-8 pb-8">
    </div>
</div>
@endsection

@section('scripts')
<script>
    function renderHistory() {
        const container = document.getElementById('history-container');
        
        // Menarik data dari LocalStorage
        const historyData = JSON.parse(localStorage.getItem('sleauth-history') || '[]');

        // Jika riwayat kosong
        if (historyData.length === 0) {
            container.innerHTML = `
                <div class="pl-8 py-10">
                    <p class="text-sm text-gray-500 italic">Belum ada riwayat pemindaian.</p>
                </div>
            `;
            return;
        }

        let html = '';
        
        // Looping data riwayat
        historyData.forEach(item => {
            const title = item.title_id || 'Tanpa Judul';
            const isHoax = item.status === 'hoax';
            
            const dotColor = isHoax ? 'bg-red-500' : 'bg-green-500';
            const badgeCls = isHoax ? 'bg-red-500/10 text-red-600' : 'bg-green-500/10 text-green-600';
            const label    = isHoax ? 'Hoaks' : 'Aman';
            const textStatus = isHoax ? "text-red-500" : "text-green-500";
            
            // Format teks agar aman saat dimasukkan ke dalam elemen onclick
            const safeTitle = title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
            
            const modalContent = `
                <div class='text-center py-6'>
                    <div class='text-5xl font-bold mb-2 ${textStatus}'>${item.score}%</div>
                    <p class='text-sm font-medium text-gray-500 uppercase tracking-widest mb-4'>Kemiripan Teks</p>
                    <p class='text-gray-700 dark:text-gray-300'>Status hasil analisis sistem kami menyatakan bahwa teks ini <strong>${label}</strong>.</p>
                </div>`;

            html += `
                <div class="relative pl-8">
                    <div class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full border-4 border-[#fafafa] dark:border-[#09090b] ${dotColor} shadow-sm transition-transform duration-300 hover:scale-125"></div>
                    
                    <div class="modal-glass rounded-xl p-5 hover:shadow-lg transition-all duration-300 group cursor-pointer hover:-translate-y-1"
                         onclick="openModal('${safeTitle}', \`${modalContent}\`, 'max-w-md')">
                        
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2 mb-3">
                            <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-md ${badgeCls}">${label}</span>
                            <span class="text-xs text-gray-500 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">schedule</span> ${item.date} • ${item.time}
                            </span>
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-white group-hover:text-primary transition-colors leading-tight">${title}</h4>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    document.addEventListener('DOMContentLoaded', renderHistory);
</script>
@endsection