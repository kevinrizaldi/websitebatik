{{-- Tabel Input Panduan Ukuran: Baju (Dinamis sesuai sizes) & Kain (Panjang x Lebar) --}}
<div x-show="isKain || sizes.length > 0"
     x-transition
     x-data='{
        guideMap: {},
        kainPanjang: "",
        kainLebar: "",
        init() {
            this.syncRows();
            const raw = @json((string) ($initialGuide ?? ""));
            if (raw.trim()) {
                const kainMatch = raw.match(/Panjang\s+(\d+)\s*cm\s*[x×]\s*Lebar\s+(\d+)\s*cm/i);
                if (kainMatch) {
                    this.kainPanjang = kainMatch[1];
                    this.kainLebar = kainMatch[2];
                } else {
                    raw.split(/\r?\n/).forEach(line => {
                        const m = line.match(/^([^:]+):\s*(.+)$/);
                        if (!m) return;
                        const key = m[1].trim();
                        this.ensureRow(key);
                        const ldMatch = m[2].match(/LD\s+(\d+)/i);
                        const pbMatch = m[2].match(/PB\s+(\d+)/i);
                        const plMatch = m[2].match(/PL\s+(\d+)/i);
                        if (ldMatch) this.guideMap[key].ld = ldMatch[1];
                        if (pbMatch) this.guideMap[key].pb = pbMatch[1];
                        if (plMatch) this.guideMap[key].pl = plMatch[1];
                    });
                }
            }
            this.$watch("sizes", () => this.syncRows(), { deep: true });
        },
        ensureRow(sizeName) {
            if (!this.guideMap[sizeName]) {
                this.guideMap[sizeName] = { ld: "", pb: "", pl: "" };
            }
            return this.guideMap[sizeName];
        },
        syncRows() {
            (this.sizes || []).forEach(s => this.ensureRow(s.name));
        },
        applyKainPreset(clear = false) {
            if (clear) {
                this.kainPanjang = "";
                this.kainLebar = "";
                return;
            }
            this.kainPanjang = "220";
            this.kainLebar = "115";
        },
        applyPreset(type) {
            const presets = {
                kemeja: {
                    S: ["104", "72", "60"], M: ["108", "74", "61"], L: ["112", "76", "62"], XL: ["116", "78", "63"], XXL: ["120", "80", "64"]
                },
                tunik: {
                    S: ["94", "68", "54"], M: ["98", "70", "55"], L: ["104", "72", "56"], XL: ["110", "74", "57"], XXL: ["116", "75", "58"]
                },
                dress: {
                    S: ["94", "132", ""], M: ["98", "135", ""], L: ["104", "137", ""], XL: ["110", "138", ""], XXL: ["116", "140", ""]
                }
            };
            const data = presets[type];
            (this.sizes || []).forEach(s => {
                const row = this.ensureRow(s.name);
                if (!data) {
                    row.ld = ""; row.pb = ""; row.pl = "";
                    return;
                }
                const upper = s.name.toUpperCase();
                if (data[upper]) {
                    row.ld = data[upper][0];
                    row.pb = data[upper][1];
                    row.pl = data[upper][2];
                }
            });
        },
        get compiledGuide() {
            if (this.isKain) {
                const p = String(this.kainPanjang).trim();
                const l = String(this.kainLebar).trim();
                if (p && l) return `Ukuran Kain: Panjang ${p} cm × Lebar ${l} cm`;
                if (p) return `Ukuran Kain: Panjang ${p} cm`;
                if (l) return `Ukuran Kain: Lebar ${l} cm`;
                return "";
            }
            return (this.sizes || [])
                .map(s => {
                    const r = this.guideMap[s.name];
                    if (!r) return null;
                    const parts = [];
                    if (String(r.ld).trim()) parts.push(`LD ${String(r.ld).trim()} cm`);
                    if (String(r.pb).trim()) parts.push(`PB ${String(r.pb).trim()} cm`);
                    if (String(r.pl).trim()) parts.push(`PL ${String(r.pl).trim()} cm`);
                    return parts.length ? `${s.name}: ${parts.join(", ")}` : null;
                })
                .filter(Boolean)
                .join("\n");
        }
     }'>
    <input type="hidden" name="panduan_ukuran" :value="compiledGuide">

    {{-- Mode Baju (Non-Kain) --}}
    <div x-show="!isKain">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <label class="block text-xs font-bold text-[#1E1B18]">
                Panduan Ukuran Produk <span class="text-stone-400 font-normal">(Size Guide - Opsional)</span>
            </label>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="applyPreset('kemeja')"
                        class="rounded-lg border border-[#E8E4DC] bg-[#FAF7F2] px-2.5 py-1 text-[10px] font-bold text-[#8C5E28] hover:bg-[#FAF0E4] transition cursor-pointer">
                    + Kemeja Pria
                </button>
                <button type="button" @click="applyPreset('tunik')"
                        class="rounded-lg border border-[#E8E4DC] bg-[#FAF7F2] px-2.5 py-1 text-[10px] font-bold text-[#8C5E28] hover:bg-[#FAF0E4] transition cursor-pointer">
                    + Tunik / Blouse
                </button>
                <button type="button" @click="applyPreset('dress')"
                        class="rounded-lg border border-[#E8E4DC] bg-[#FAF7F2] px-2.5 py-1 text-[10px] font-bold text-[#8C5E28] hover:bg-[#FAF0E4] transition cursor-pointer">
                    + Dress / Gamis
                </button>
                <button type="button" @click="applyPreset('clear')"
                        class="rounded-lg border border-stone-200 bg-white px-2 py-1 text-[10px] font-semibold text-stone-500 hover:bg-stone-50 transition cursor-pointer">
                    Kosongkan
                </button>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#ECE5D8] bg-[#FAF7F2]/60">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-[#ECE5D8] bg-[#FAF7F2] text-[10px] font-bold uppercase tracking-wider text-stone-500">
                        <th class="py-2 px-3 w-20 text-center">Ukuran</th>
                        <th class="py-2 px-2.5">Lingkar Dada (cm)</th>
                        <th class="py-2 px-2.5">Panjang Baju (cm)</th>
                        <th class="py-2 px-2.5">Panjang Lengan (cm)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ECE5D8]/70 bg-white">
                    <template x-for="s in sizes" :key="s.name">
                        <tr>
                            <td class="py-1.5 px-3 text-center font-bold text-[#1E1B18]" x-text="s.name"></td>
                            <td class="py-1.5 px-2">
                                <input type="number" min="0" max="300" x-model="ensureRow(s.name).ld" placeholder="cth: 104"
                                       class="w-full rounded-lg border border-[#ECE5D8] bg-[#FAF7F2] px-2.5 py-1.5 text-xs text-[#1E1B18] placeholder-stone-400 focus:border-[#8C6D58] focus:bg-white focus:outline-none">
                            </td>
                            <td class="py-1.5 px-2">
                                <input type="number" min="0" max="300" x-model="ensureRow(s.name).pb" placeholder="cth: 72"
                                       class="w-full rounded-lg border border-[#ECE5D8] bg-[#FAF7F2] px-2.5 py-1.5 text-xs text-[#1E1B18] placeholder-stone-400 focus:border-[#8C6D58] focus:bg-white focus:outline-none">
                            </td>
                            <td class="py-1.5 px-2">
                                <input type="number" min="0" max="200" x-model="ensureRow(s.name).pl" placeholder="opsional"
                                       class="w-full rounded-lg border border-[#ECE5D8] bg-[#FAF7F2] px-2.5 py-1.5 text-xs text-[#1E1B18] placeholder-stone-400 focus:border-[#8C6D58] focus:bg-white focus:outline-none">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p class="text-[10px] text-stone-400 mt-1.5">Baris ukuran otomatis mengikuti daftar ukuran stok di atas. Jika dikosongkan semua, etalase otomatis memakai tabel ukuran standar.</p>
    </div>

    {{-- Mode Kain Lembaran --}}
    <div x-show="isKain">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <label class="block text-xs font-bold text-[#1E1B18]">
                Ukuran Dimensi Kain <span class="text-stone-400 font-normal">(Opsional)</span>
            </label>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="applyKainPreset(false)"
                        class="rounded-lg border border-[#E8E4DC] bg-[#FAF7F2] px-2.5 py-1 text-[10px] font-bold text-[#8C5E28] hover:bg-[#FAF0E4] transition cursor-pointer">
                    + Standar Kain (220 × 115 cm)
                </button>
                <button type="button" @click="applyKainPreset(true)"
                        class="rounded-lg border border-stone-200 bg-white px-2 py-1 text-[10px] font-semibold text-stone-500 hover:bg-stone-50 transition cursor-pointer">
                    Kosongkan
                </button>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-[#ECE5D8] bg-[#FAF7F2]/60 p-3">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-stone-500 mb-1">Panjang Kain (cm)</label>
                <input type="number" min="0" max="1000" x-model="kainPanjang" placeholder="cth: 220"
                       class="w-full rounded-lg border border-[#ECE5D8] bg-white px-3 py-2 text-xs text-[#1E1B18] placeholder-stone-400 focus:border-[#8C6D58] focus:outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-stone-500 mb-1">Lebar Kain (cm)</label>
                <input type="number" min="0" max="1000" x-model="kainLebar" placeholder="cth: 115"
                       class="w-full rounded-lg border border-[#ECE5D8] bg-white px-3 py-2 text-xs text-[#1E1B18] placeholder-stone-400 focus:border-[#8C6D58] focus:outline-none">
            </div>
        </div>
        <p class="text-[10px] text-stone-400 mt-1.5">Menampilkan dimensi panjang × lebar lembaran kain pada halaman detail produk.</p>
    </div>
</div>
