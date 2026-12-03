    <!-- ================= MODAL UBAH / TAMBAH ALAMAT ================= -->
    <div x-cloak x-show="editAddressModal" 
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="editAddressModal" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="editAddressModal = false"
                 class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs transition-opacity"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="editAddressModal" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 :class="modalView === 'form' ? 'sm:max-w-lg border-[#ECE4D8] p-6 sm:p-8' : 'sm:max-w-xl border-stone-200'"
                 class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:w-full border">
                
                <!-- Modal Header -->
                <div :class="modalView === 'form' ? 'border-b border-stone-100 pb-4 bg-white' : 'px-6 py-5 bg-[#FAF7F2] border-b border-[#ECE4D8]'"
                     class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <button x-show="modalView === 'form' && savedAddresses.length > 0" 
                                @click="modalView = 'list'" 
                                type="button" 
                                class="p-1.5 -ml-1 text-stone-500 hover:text-stone-900 rounded-lg hover:bg-stone-100 transition flex items-center gap-1 text-xs font-semibold mr-1"
                                title="Kembali ke daftar alamat">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span class="hidden sm:inline">Daftar</span>
                        </button>
                        <div>
                            <h3 :class="modalView === 'form' ? 'text-lg font-bold text-stone-900' : 'text-base font-bold text-stone-900 flex items-center gap-2'">
                                <span x-show="modalView === 'list'">Pilih Alamat Pengiriman</span>
                                <span x-show="modalView === 'form'" x-text="formMode === 'edit' ? 'Ubah Alamat' : 'Tambah Alamat Baru'"></span>
                            </h3>
                            <p class="text-xs text-stone-500 mt-0.5">
                                <span x-show="modalView === 'list'">Pilih alamat tersimpan atau tambahkan alamat baru</span>
                                <span x-show="modalView === 'form'">Lengkapi data alamat untuk pengiriman pesanan.</span>
                            </p>
                        </div>
                    </div>
                    <button @click="editAddressModal = false"
                            :class="modalView === 'form' ? 'rounded-full p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700' : 'p-1.5 text-stone-400 hover:text-stone-700 rounded-lg hover:bg-stone-200/50 transition'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- ================= VIEW 1: DAFTAR ALAMAT TERSIMPAN ================= -->
                <div x-show="modalView === 'list'" class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-stone-800 uppercase tracking-wider">
                            Pilih Alamat Tersimpan
                        </h4>
                        <span class="text-[11px] font-semibold text-stone-500" x-text="savedAddresses.length + ' alamat tersedia'"></span>
                    </div>

                    <div x-show="savedAddresses.length > 0" class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        <template x-for="addr in savedAddresses" :key="addr.id">
                            <div :class="selectedAddressId === addr.id ? 'border-[#B58742] bg-[#FAF7F2] ring-2 ring-[#B58742]/20 shadow-xs' : 'border-stone-200 hover:border-stone-300 bg-white'"
                                 class="p-4 rounded-2xl border transition-all flex flex-col gap-2.5">
                                <div class="flex items-start justify-between gap-3">
                                    <button @click="selectAddress(addr.id); editAddressModal = false; showToast('Alamat pengiriman berhasil dipilih!')" 
                                            type="button" 
                                            class="flex-1 text-left flex items-start gap-3">
                                        <!-- Radio Selector Circle -->
                                        <div class="mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition"
                                             :class="selectedAddressId === addr.id ? 'border-[#B58742] bg-[#B58742]' : 'border-stone-300'">
                                            <div x-show="selectedAddressId === addr.id" class="w-1.5 h-1.5 rounded-full bg-white"></div>
                                        </div>

                                        <div class="flex-1 min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-bold text-sm text-stone-900" x-text="addr.penerima"></span>
                                                <span class="px-2 py-0.5 rounded-md bg-[#201A17] text-[#E5C38E] text-[10px] font-bold uppercase tracking-wider" x-text="addr.label || 'Rumah'"></span>
                                                <span x-show="addr.isUtama" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Utama</span>
                                            </div>
                                            <p class="text-xs text-stone-500 font-medium mt-0.5" x-text="addr.phone"></p>
                                            <p class="text-xs text-stone-700 leading-relaxed mt-1" x-text="addr.address + (addr.district ? ', Kec. ' + addr.district : '') + (addr.city ? ', ' + addr.city : '') + (addr.province ? ', ' + addr.province : '') + (addr.postalCode ? ' ' + addr.postalCode : '')"></p>
                                            <template x-if="addr.latitude && addr.longitude">
                                                <div class="mt-1 flex items-center gap-1 text-[11px] text-[#8C6226]">
                                                    <svg class="h-3.5 w-3.5 text-[#B58742]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                                    <span>Titik Maps Terpasang</span>
                                                </div>
                                            </template>
                                        </div>
                                    </button>

                                    <!-- Action Buttons -->
                                    <div class="flex items-center gap-1.5 shrink-0 pt-0.5">
                                        <button @click.stop="openEditSingleAddress(addr)" 
                                                type="button" 
                                                title="Ubah data alamat ini"
                                                class="px-2.5 py-1 text-xs font-semibold text-stone-700 hover:text-stone-950 bg-white hover:bg-stone-100 rounded-lg transition border border-stone-200">
                                            Ubah
                                        </button>
                                        <button @click.stop="deleteAddress(addr.id)" 
                                                type="button" 
                                                title="Hapus alamat ini" 
                                                class="p-1.5 text-stone-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Card Footer: Set Primary / Select -->
                                <div class="flex items-center justify-between pt-2 border-t border-stone-100 text-xs">
                                    <div>
                                        <button x-show="!addr.isUtama" 
                                                @click.stop="setPrimaryAddress(addr.id)" 
                                                type="button" 
                                                class="text-[11px] font-semibold text-stone-500 hover:text-[#B58742] transition underline">
                                            Jadikan Alamat Utama
                                        </button>
                                        <span x-show="addr.isUtama" class="text-[11px] font-semibold text-emerald-700 flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                            Alamat Utama Anda
                                        </span>
                                    </div>

                                    <button @click="selectAddress(addr.id); editAddressModal = false; showToast('Alamat pengiriman berhasil dipilih!')"
                                            type="button"
                                            :class="selectedAddressId === addr.id ? 'bg-[#201A17] text-white' : 'bg-white hover:bg-stone-100 text-stone-800 border border-stone-200'"
                                            class="px-3.5 py-1 rounded-xl text-xs font-bold transition">
                                        <span x-text="selectedAddressId === addr.id ? 'Dipilih' : 'Gunakan Alamat'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Button Tambah Alamat Baru -->
                    <button @click="openAddAddress()" type="button"
                            class="w-full py-3.5 rounded-2xl border-2 border-dashed border-stone-300 hover:border-[#B58742] hover:bg-[#FAF7F2] text-stone-700 hover:text-stone-900 text-xs font-bold transition flex items-center justify-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-amber-100 text-[#B58742] flex items-center justify-center font-bold text-sm leading-none">+</span>
                        Tambah Alamat Baru
                    </button>
                </div>

                <!-- ================= VIEW 2: FORM TAMBAH / UBAH ALAMAT ================= -->
                <div x-show="modalView === 'form'" class="mt-4 space-y-3 max-h-[70vh] overflow-y-auto pr-1">
                    <!-- Baris 1: Nama Lengkap & Nomor Telepon -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-stone-500">
                                Nama Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   x-model="tempAddress.recipient"
                                   @input="tempAddress.recipient = tempAddress.recipient.replace(/[^a-zA-Z\s\'.()\-]/g, '')"
                                   placeholder="Nama Lengkap"
                                   class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm focus:border-stone-400 focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-stone-500">
                                Nomor Telepon <span class="text-rose-500">*</span>
                            </label>
                            <input type="tel" 
                                   inputmode="tel"
                                   maxlength="16"
                                   x-model="tempAddress.phone"
                                   @input="tempAddress.phone = tempAddress.phone.replace(/[^\d+]/g, '')"
                                   placeholder="Nomor Telepon (08xxxxxxxxxx atau +62...)"
                                   class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm focus:border-stone-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Baris 2: Pemilih Wilayah Terpadu ala Shopee (Provinsi, Kota, Kecamatan, Kode Pos) -->
                    <div class="space-y-1.5" @click.outside="if (regionPickerOpen && tempAddress.city) regionPickerOpen = false">
                        <div class="flex items-center justify-between mb-0.5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">
                                Provinsi, Kota, Kabupaten, Kecamatan, Kode Pos <span class="text-rose-500">*</span>
                            </label>
                            <button type="button"
                                    x-show="tempAddress.province"
                                    @click="tempAddress.provinceId = ''; tempAddress.province = ''; tempAddress.cityId = ''; tempAddress.city = ''; tempAddress.districtId = ''; tempAddress.district = ''; tempAddress.postalCode = ''; regionPickerOpen = true; activeRegionTab = 'provinsi';"
                                    class="text-[11px] font-medium text-stone-400 hover:text-stone-700">
                                Reset
                            </button>
                        </div>
                        
                        <div @click="regionPickerOpen = !regionPickerOpen; if (regionPickerOpen) { loadProvincesForCheckout(); if (tempAddress.cityId && !tempAddress.district) { activeRegionTab = 'kecamatan'; loadDistrictsForCheckout(tempAddress.cityId); } else if (tempAddress.provinceId && !tempAddress.city) { activeRegionTab = 'kota'; } else if (!tempAddress.provinceId) { activeRegionTab = 'provinsi'; } searchRegion = ''; }"
                             class="flex items-center justify-between w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm cursor-pointer hover:border-stone-400 transition select-none">
                            <span :class="checkoutRegionDisplay ? 'text-stone-900 font-medium' : 'text-stone-400'"
                                  x-text="checkoutRegionDisplay || 'Pilih Provinsi, Kota, Kabupaten, Kecamatan, Kode Pos'"></span>
                            <div class="flex items-center gap-1.5 text-stone-400">
                                <svg class="h-4 w-4 transition-transform duration-200"
                                     :class="regionPickerOpen ? 'rotate-180 text-stone-700' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                </svg>
                            </div>
                        </div>

                        <!-- Panel Tab Selector Terbuka secara IN-FLOW / Inline -->
                        <div x-show="regionPickerOpen"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="w-full rounded-2xl border border-stone-200 bg-[#FAF7F2]/70 p-3 shadow-xs">
                            
                            <!-- Input Pencarian di dalam Dropdown -->
                            <div class="relative mb-2">
                                <input type="text"
                                       x-model="searchRegion"
                                       :placeholder="'Cari ' + (activeRegionTab === 'provinsi' ? 'provinsi' : (activeRegionTab === 'kota' ? 'kota atau kabupaten' : (activeRegionTab === 'kecamatan' ? 'kecamatan' : 'kode pos'))) + '...'"
                                       class="w-full rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs text-stone-800 placeholder-stone-400 focus:border-[#201A17] focus:bg-white focus:outline-none">
                                <svg class="absolute right-2.5 top-2.5 h-3.5 w-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>

                            <!-- Header Tab: Provinsi | Kota/Kabupaten | Kecamatan | Kode Pos -->
                            <div class="grid grid-cols-4 border-b border-stone-200/80 text-xs font-semibold">
                                <button type="button"
                                        @click="activeRegionTab = 'provinsi'; searchRegion = '';"
                                        :class="activeRegionTab === 'provinsi' ? 'border-b-2 border-[#201A17] text-[#201A17] font-bold' : 'text-stone-400 hover:text-stone-600'"
                                        class="pb-2 px-1 text-center transition">
                                    Provinsi
                                </button>
                                <button type="button"
                                        @click="if (tempAddress.provinceId) { activeRegionTab = 'kota'; searchRegion = ''; }"
                                        :disabled="!tempAddress.provinceId"
                                        :class="activeRegionTab === 'kota' ? 'border-b-2 border-[#201A17] text-[#201A17] font-bold' : (tempAddress.provinceId ? 'text-stone-400 hover:text-stone-600' : 'text-stone-300 cursor-not-allowed')"
                                        class="pb-2 px-1 text-center transition">
                                    <span class="hidden sm:inline">Kota/Kabupaten</span>
                                    <span class="sm:hidden">Kota/Kab</span>
                                </button>
                                <button type="button"
                                        @click="if (tempAddress.cityId) { activeRegionTab = 'kecamatan'; searchRegion = ''; }"
                                        :disabled="!tempAddress.cityId"
                                        :class="activeRegionTab === 'kecamatan' ? 'border-b-2 border-[#201A17] text-[#201A17] font-bold' : (tempAddress.cityId ? 'text-stone-400 hover:text-stone-600' : 'text-stone-300 cursor-not-allowed')"
                                        class="pb-2 px-1 text-center transition">
                                    Kecamatan
                                </button>
                                <button type="button"
                                        @click="if (tempAddress.cityId) { activeRegionTab = 'kodepos'; }"
                                        :disabled="!tempAddress.cityId"
                                        :class="activeRegionTab === 'kodepos' ? 'border-b-2 border-[#201A17] text-[#201A17] font-bold' : (tempAddress.cityId ? 'text-stone-400 hover:text-stone-600' : 'text-stone-300 cursor-not-allowed')"
                                        class="pb-2 px-1 text-center transition">
                                    Kode Pos
                                </button>
                            </div>

                            <!-- Tab Provinsi -->
                            <div x-show="activeRegionTab === 'provinsi'" class="mt-2 max-h-48 overflow-y-auto overscroll-contain space-y-0.5 pr-1">
                                <div x-show="loadingProvinces" class="py-6 text-center text-xs text-stone-400">
                                    Memuat daftar provinsi...
                                </div>
                                <template x-for="p in filteredCheckoutProvinces" :key="p.province_id">
                                    <button type="button"
                                            @click="selectCheckoutProvince(p)"
                                            :class="String(tempAddress.provinceId) === String(p.province_id) ? 'bg-[#FAF3EA] text-[#8C6226] font-bold' : 'text-stone-700 hover:bg-stone-100/70 bg-white'"
                                            class="w-full text-left px-3 py-2 text-xs rounded-lg transition flex items-center justify-between border border-transparent hover:border-stone-200">
                                        <span x-text="p.province"></span>
                                        <span x-show="String(tempAddress.provinceId) === String(p.province_id)" class="text-[#8C6226] font-bold">[Pilih]</span>
                                    </button>
                                </template>
                                <div x-show="!loadingProvinces && filteredCheckoutProvinces.length === 0" class="py-4 text-center text-xs text-stone-400">
                                    Tidak ada provinsi yang cocok.
                                </div>
                            </div>

                            <!-- Tab Kota/Kabupaten -->
                            <div x-show="activeRegionTab === 'kota'" class="mt-2 max-h-48 overflow-y-auto overscroll-contain space-y-0.5 pr-1">
                                <div x-show="loadingCities" class="py-6 text-center text-xs text-stone-400">
                                    Memuat daftar kota & kabupaten...
                                </div>
                                <template x-for="c in filteredCheckoutCities" :key="c.city_id + '-' + c.type + '-' + c.city_name">
                                    <button type="button"
                                            @click="selectCheckoutCity(c)"
                                            :class="String(tempAddress.cityId) === String(c.city_id) && tempAddress.city === ((c.type ? c.type + ' ' : '') + c.city_name) ? 'bg-[#FAF3EA] text-[#8C6226] font-bold' : 'text-stone-700 hover:bg-stone-100/70 bg-white'"
                                            class="w-full text-left px-3 py-2 text-xs rounded-lg transition flex items-center justify-between border border-transparent hover:border-stone-200">
                                        <span x-text="(c.type ? c.type + ' ' : '') + c.city_name"></span>
                                    </button>
                                </template>
                                <div x-show="!loadingCities && filteredCheckoutCities.length === 0" class="py-4 text-center text-xs text-stone-400">
                                    Tidak ada kota atau kabupaten yang cocok.
                                </div>
                            </div>

                            <!-- Tab Kecamatan -->
                            <div x-show="activeRegionTab === 'kecamatan'" class="mt-2 max-h-48 overflow-y-auto overscroll-contain space-y-0.5 pr-1">
                                <div x-show="loadingDistricts" class="py-6 text-center text-xs text-stone-400">
                                    Memuat daftar kecamatan...
                                </div>
                                <template x-for="d in filteredCheckoutDistricts" :key="d.district_id">
                                    <button type="button"
                                            @click="selectCheckoutDistrict(d)"
                                            :class="String(tempAddress.districtId) === String(d.district_id) ? 'bg-[#FAF3EA] text-[#8C6226] font-bold' : 'text-stone-700 hover:bg-stone-100/70 bg-white'"
                                            class="w-full text-left px-3 py-2 text-xs rounded-lg transition flex items-center justify-between border border-transparent hover:border-stone-200">
                                        <span x-text="d.district_name"></span>
                                        <span x-show="String(tempAddress.districtId) === String(d.district_id)" class="text-[#8C6226] font-bold">[Pilih]</span>
                                    </button>
                                </template>
                                <div x-show="!loadingDistricts && filteredCheckoutDistricts.length === 0" class="py-3 text-center space-y-2">
                                    <p class="text-xs text-stone-500">Kecamatan tidak ditemukan dalam daftar otomatis.</p>
                                    <div class="flex items-center gap-2 px-2">
                                        <input type="text"
                                               x-model="tempAddress.district"
                                               placeholder="Ketik nama kecamatan..."
                                               class="w-full rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs focus:border-stone-400 focus:outline-none">
                                        <button type="button"
                                                @click="activeRegionTab = 'kodepos'; searchCheckoutAddressLocation(false); loadCheckoutPostalCodes(tempAddress.district, tempAddress.city, tempAddress.cityId);"
                                                class="rounded-xl bg-[#201A17] text-white px-3 py-1.5 text-xs font-semibold hover:bg-stone-800 transition whitespace-nowrap">
                                            Pilih
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab Kode Pos Otomatis ala Shopee -->
                            <div x-show="activeRegionTab === 'kodepos'" class="mt-2 space-y-2">
                                <div x-show="loadingPostalCodes" class="py-6 text-center text-xs text-stone-400">
                                    <svg class="w-4 h-4 animate-spin inline mr-1.5 text-[#B58742]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    Memuat daftar kode pos...
                                </div>

                                <div x-show="!loadingPostalCodes && postalCodesList.length > 0" class="max-h-48 overflow-y-auto overscroll-contain space-y-0.5 pr-1">
                                    <template x-for="item in filteredCheckoutPostalCodes" :key="item.postal_code + '-' + (item.subdistrict || '')">
                                        <button type="button"
                                                @click="selectCheckoutPostalCode(item.postal_code)"
                                                :class="tempAddress.postalCode === item.postal_code ? 'bg-[#FAF3EA] text-[#8C6226] font-bold' : 'text-stone-700 hover:bg-stone-100/70 bg-white'"
                                                class="w-full text-left px-3 py-2 text-xs rounded-lg transition flex items-center justify-between border border-transparent hover:border-stone-200">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono font-bold" x-text="item.postal_code"></span>
                                            </div>
                                            <span x-show="tempAddress.postalCode === item.postal_code" class="text-[#8C6226] font-bold">[Pilih]</span>
                                        </button>
                                    </template>
                                </div>

                                <div x-show="!loadingPostalCodes && filteredCheckoutPostalCodes.length === 0 && postalCodesList.length > 0" class="py-4 text-center text-xs text-stone-400">
                                    Tidak ada kode pos yang cocok dengan pencarian.
                                </div>

                                <div x-show="!loadingPostalCodes && postalCodesList.length === 0" class="py-3 text-center space-y-2">
                                    <p class="text-xs text-stone-500">Kode pos tidak ditemukan dalam daftar otomatis.</p>
                                    <div class="flex items-center gap-2 px-2">
                                        <input type="text"
                                               x-model="tempAddress.postalCode"
                                               maxlength="5"
                                               placeholder="Ketik 5 digit kode pos..."
                                               class="w-full rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs focus:border-stone-400 focus:outline-none">
                                        <button type="button"
                                                @click="regionPickerOpen = false;"
                                                class="rounded-xl bg-[#201A17] text-white px-3 py-1.5 text-xs font-semibold hover:bg-stone-800 transition whitespace-nowrap">
                                            Pilih
                                        </button>
                                    </div>
                                </div>

                                <div x-show="!loadingPostalCodes && postalCodesList.length > 0" class="pt-2 border-t border-stone-200/60 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-stone-500 text-[11px]">Kode Pos:</span>
                                        <span class="font-mono font-bold text-stone-900 bg-stone-100 px-2 py-0.5 rounded" x-text="tempAddress.postalCode || '-'"></span>
                                    </div>
                                    <button type="button"
                                            @click="regionPickerOpen = false;"
                                            class="rounded-xl bg-[#201A17] text-white px-4 py-1.5 text-xs font-semibold hover:bg-stone-800 transition shadow-xs">
                                        OK / Selesai
                                    </button>
                                </div>
                            </div>

                            <!-- Footer Panel: Tombol Tutup -->
                            <div class="mt-2 pt-2 border-t border-stone-200/80 flex items-center justify-between text-[11px]">
                                <span class="text-stone-400">Pilih wilayah dari tab di atas</span>
                                <button type="button"
                                        @click="regionPickerOpen = false"
                                        class="font-semibold text-stone-600 hover:text-stone-900 transition">
                                    Tutup Pilihan
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Baris 3: Nama Jalan, Gedung, No. Rumah -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">
                                Nama Jalan, Gedung, No. Rumah <span class="text-rose-500">*</span>
                            </label>
                            <button type="button" 
                                    @click="searchCheckoutAddressLocation(true)" 
                                    :disabled="isSearchingLocation || !tempAddress.address" 
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#8C6226] hover:text-[#B58742] disabled:opacity-40 transition">
                                <svg class="w-3 h-3 animate-spin" x-show="isSearchingLocation" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <svg class="w-3 h-3" x-show="!isSearchingLocation" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                                <span x-text="isSearchingLocation ? 'Mencari...' : 'Cari di Peta'"></span>
                            </button>
                        </div>
                        <textarea x-model="tempAddress.address"
                                  @input="onCheckoutAddressInput()"
                                  rows="3"
                                  placeholder="Nama Jalan, Nomor Gedung/Rumah, RT/RW, Patokan"
                                  class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm focus:border-stone-400 focus:outline-none"></textarea>
                        
                        <!-- Notifikasi Otomatis ala Shopee -->
                        <div x-show="isSearchingLocation" class="mt-1 flex items-center gap-1.5 text-[11px] text-[#8C6226]">
                            <svg class="h-3 w-3 animate-spin text-[#B58742]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Menyesuaikan titik peta ke alamat jalan...</span>
                        </div>
                        <div x-show="locationAutoFound && !isSearchingLocation" class="mt-1 flex items-center gap-1.5 text-[11px] text-emerald-700">
                            <svg class="h-3.5 w-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            <span>Titik peta otomatis disesuaikan ke alamat jalan. Geser pin jika ingin lebih presisi.</span>
                        </div>
                    </div>

                    <!-- Baris 4: Detail Lainnya (Cth: Blok / Unit No., Patokan) -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 mb-1">
                            Detail Lainnya (Cth: Blok / Unit No., Patokan)
                        </label>
                        <input type="text"
                               x-model="tempAddress.detailLainnya"
                               placeholder="Cth: Blok B3 No. 12, Sebelah Masjid, Cat Pagar Hitam"
                               class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm focus:border-stone-400 focus:outline-none">
                    </div>

                    <!-- Baris 5: Titik Pin Peta (OpenStreetMap via Leaflet) -->
                    <div class="space-y-2 pt-2 border-t border-stone-200/80">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">
                                    Titik Pin Lokasi (Peta)
                                </label>
                                <p class="text-[11px] text-stone-500">
                                    Klik peta atau geser pin merah ke lokasi rumah yang tepat.
                                </p>
                            </div>
                        </div>

                        <!-- Pesan Status Geolocation Non-blocking -->
                        <div x-show="geoErrorMsg" x-transition class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 flex items-start justify-between gap-2">
                            <div class="flex items-start gap-1.5">
                                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="whitespace-pre-line leading-relaxed" x-text="geoErrorMsg"></span>
                            </div>
                            <button type="button" @click="geoErrorMsg = ''" class="text-amber-500 hover:text-amber-800 font-bold shrink-0" aria-label="Tutup"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                        </div>

                        <!-- Leaflet Map Container -->
                        <div class="relative z-0 isolate overflow-hidden rounded-2xl border border-stone-200 bg-stone-100" style="isolation: isolate;">
                            <div id="checkout-leaflet-map-picker" style="height: 240px; width: 100%; min-height: 220px;" class="w-full z-0"></div>
                            <div x-show="resolvingAddress" class="absolute top-2 right-2 bg-white/90 backdrop-blur-xs px-2 py-1 rounded text-[10px] font-semibold text-stone-600 shadow-xs border border-stone-200 z-10 flex items-center gap-1">
                                <span class="animate-pulse">●</span> Mencari nama jalan...
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                            <div class="space-y-0.5">
                                <template x-if="tempAddress.latitude && tempAddress.longitude">
                                    <p class="text-stone-700">
                                        Koordinat: <span class="font-mono font-semibold text-stone-900" x-text="Number(tempAddress.latitude).toFixed(6) + ', ' + Number(tempAddress.longitude).toFixed(6)"></span>
                                    </p>
                                </template>
                                <template x-if="pinAddressHint">
                                    <p class="text-[10px] text-stone-500 line-clamp-1 italic" x-text="'Patokan: ' + pinAddressHint"></p>
                                </template>
                            </div>
                            <button type="button" 
                                    x-show="tempAddress.latitude && tempAddress.longitude" 
                                    @click="clearCheckoutPin()" 
                                    class="text-xs font-medium text-rose-600 hover:underline">
                                Hapus Pin
                            </button>
                        </div>
                    </div>

                    <!-- Tandai Sebagai (Rumah / Kantor) ala Shopee -->
                    <div class="pt-1">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-stone-500">Tandai Sebagai</label>
                        <div class="flex items-center gap-2.5">
                            <button type="button" 
                                    @click="tempAddress.label = 'Rumah'" 
                                    :class="tempAddress.label === 'Rumah' ? 'border-[#201A17] bg-[#201A17] text-white shadow-xs font-bold' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300'"
                                    class="inline-flex items-center justify-center rounded-xl border px-4 py-2 text-xs font-semibold transition">
                                Rumah
                            </button>
                            <button type="button" 
                                    @click="tempAddress.label = 'Kantor'" 
                                    :class="tempAddress.label === 'Kantor' ? 'border-[#201A17] bg-[#201A17] text-white shadow-xs font-bold' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300'"
                                    class="inline-flex items-center justify-center rounded-xl border px-4 py-2 text-xs font-semibold transition">
                                Kantor
                            </button>
                        </div>
                    </div>

                    <!-- Atur Sebagai Alamat Utama -->
                    <label class="flex items-center gap-2.5 text-xs text-stone-700 pt-1 cursor-pointer select-none">
                        <input type="checkbox" 
                               x-model="tempAddress.isUtama"
                               class="h-4 w-4 rounded border-stone-300 text-stone-900 focus:ring-0">
                        <span class="font-medium">Atur sebagai Alamat Utama</span>
                    </label>
                </div>

                <!-- Modal Footer -->
                <div :class="modalView === 'form' ? 'mt-6 flex items-center justify-end gap-3 border-t border-stone-100 pt-3' : 'px-6 py-4 bg-stone-50 border-t border-stone-200 flex items-center justify-between'">
                    <button x-show="modalView === 'list'" 
                            @click="editAddressModal = false" 
                            type="button"
                            class="px-4 py-2 text-xs font-semibold text-stone-600 hover:text-stone-900 transition">
                        Tutup
                    </button>
                    <button x-show="modalView === 'form'" 
                            @click="savedAddresses.length > 0 ? modalView = 'list' : editAddressModal = false" 
                            type="button"
                            class="rounded-xl px-4 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-100 transition">
                        Nanti Saja
                    </button>

                    <button x-show="modalView === 'form'" 
                            @click="saveAddress()" 
                            :disabled="modalSaving"
                            type="button"
                            class="rounded-xl bg-[#201A17] px-6 py-2.5 text-xs font-semibold text-white hover:bg-stone-800 disabled:opacity-50 transition shadow-xs flex items-center gap-2">
                        <svg x-show="modalSaving" class="animate-spin -ml-1 mr-1 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="modalSaving ? 'Menyimpan...' : (formMode === 'add' ? 'Simpan Alamat' : 'Simpan Perubahan')"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
