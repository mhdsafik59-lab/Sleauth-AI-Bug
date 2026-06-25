import React from "react";
import FloatingLines from "./FloatingLines";
import MagicBento from "./MagicBento";

export default function LandingPage() {
    return (
        // Menggunakan text-gray-900 untuk mode terang dan dark:text-white untuk mode gelap
        <div className="relative w-full min-h-screen text-gray-900 dark:text-white flex flex-col items-center transition-colors duration-300">
            {/* Latar Belakang Ombak: opacity disesuaikan agar tidak terlalu menyilaukan di mode terang */}
            <div className="absolute inset-0 z-0 opacity-40 dark:opacity-60 pointer-events-none">
                <FloatingLines
                    linesGradient={["#9333ea", "#ec4899", "#a855f7"]}
                    animationSpeed={0.8}
                />
            </div>

            <main className="relative z-10 w-full max-w-7xl px-6 pt-16 pb-24 flex flex-col items-center">
                {/* Lencana */}
                <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 text-purple-600 dark:text-purple-300 text-sm font-medium mb-10 backdrop-blur-md shadow-sm dark:shadow-lg">
                    <span className="material-symbols-outlined text-[16px]">
                        verified_user
                    </span>
                    Sistem Verifikasi Fakta AI
                </div>

                {/* Teks Judul */}
                <div className="text-center max-w-4xl mx-auto mb-12">
                    <h1 className="text-5xl md:text-7xl font-extrabold tracking-tight leading-tight mb-6">
                        Saring pesannya, <br className="hidden md:block" />
                        <span className="text-transparent bg-clip-text bg-gradient-to-r from-purple-500 to-pink-500 drop-shadow-sm dark:drop-shadow-lg">
                            sebelum sharing.
                        </span>
                    </h1>
                    <p className="text-gray-600 dark:text-gray-400 text-lg md:text-xl font-medium max-w-2xl mx-auto leading-relaxed">
                        Kecerdasan Buatan (Explainable AI) untuk membongkar
                        hoaks dalam hitungan detik. Cek fakta dengan akurasi
                        tinggi dan transparansi logika.
                    </p>
                </div>

                {/* Tombol Aksi */}
                <div className="flex flex-col sm:flex-row gap-5 mb-24">
                    <a
                        href="/verify"
                        className="px-8 py-4 rounded-full bg-purple-600 hover:bg-purple-500 text-white font-bold transition-all shadow-[0_0_20px_rgba(147,51,234,0.3)] dark:shadow-[0_0_30px_rgba(147,51,234,0.4)] hover:-translate-y-1 flex items-center justify-center gap-2"
                    >
                        <span className="material-symbols-outlined text-[20px]">
                            search
                        </span>
                        Mulai Cek Fakta
                    </a>
                    <a
                        href="/database"
                        className="px-8 py-4 rounded-full bg-gray-200/50 dark:bg-white/5 border border-gray-300 dark:border-white/10 hover:bg-gray-300/50 dark:hover:bg-white/10 text-gray-800 dark:text-white font-bold transition-all flex items-center justify-center gap-2 hover:-translate-y-1"
                    >
                        <span className="material-symbols-outlined text-[20px]">
                            database
                        </span>
                        Lihat Arsip Hoaks
                    </a>
                </div>

                {/* Wrapper Bento Grid */}
                <div className="w-full relative z-20">
                    <MagicBento />
                </div>
            </main>

            {/* PERBAIKAN: from-[#fafafa] sudah saya ubah menjadi from-white di sini agar menyatu dengan background terang */}
            <div className="absolute bottom-0 left-0 w-full h-40 bg-gradient-to-t from-white dark:from-[#111117] to-transparent z-0 pointer-events-none"></div>
        </div>
    );
}
