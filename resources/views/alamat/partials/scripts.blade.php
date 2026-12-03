    <script>
        function addressManager() {
            return {
                addressModalOpen: false,
                modalMode: 'add',
                editingId: null,
                saving: false,
                formErrors: [],
                provinces: [],
                cities: [],
                districts: [],
                postalCodesList: [],
                loadingProvinces: false,
                loadingCities: false,
                loadingDistricts: false,
                loadingPostalCodes: false,
                geoErrorMsg: '',
                regionPickerOpen: false,
                activeRegionTab: 'provinsi',
                searchRegion: '',
                get regionDisplay() {
                    const parts = [];
                    if (this.addrForm.provinsi) parts.push(this.addrForm.provinsi);
                    if (this.addrForm.kota) parts.push(this.addrForm.kota);
                    if (this.addrForm.kecamatan) parts.push(this.addrForm.kecamatan);
                    if (this.addrForm.kodepos) parts.push(this.addrForm.kodepos);
                    return parts.join(', ');
                },
                get filteredProvinces() {
                    if (!this.searchRegion) return this.provinces;
                    const s = this.searchRegion.toLowerCase();
                    const cleanS = s.replace(/[\s\-_.]+/g, '');
                    return this.provinces.filter(p => {
                        const name = (p.province || '').toLowerCase();
                        const cleanName = name.replace(/[\s\-_.]+/g, '');
                        return name.includes(s) || (cleanS && cleanName.includes(cleanS));
                    });
                },
                get filteredCities() {
                    if (!this.searchRegion) return this.cities;
                    const s = this.searchRegion.toLowerCase();
                    const cleanS = s.replace(/[\s\-_.]+/g, '');
                    return this.cities.filter(c => {
                        const full = (((c.type ? c.type + ' ' : '') + c.city_name) || '').toLowerCase();
                        const name = (c.city_name || '').toLowerCase();
                        const cleanFull = full.replace(/[\s\-_.]+/g, '');
                        const cleanName = name.replace(/[\s\-_.]+/g, '');
                        return full.includes(s) || name.includes(s) || (cleanS && (cleanFull.includes(cleanS) || cleanName.includes(cleanS)));
                    });
                },
                get filteredDistricts() {
                    if (!this.searchRegion) return this.districts;
                    const s = this.searchRegion.toLowerCase();
                    const cleanS = s.replace(/[\s\-_.]+/g, '');
                    return this.districts.filter(d => {
                        const name = (d.district_name || '').toLowerCase();
                        const cleanName = name.replace(/[\s\-_.]+/g, '');
                        return name.includes(s) || (cleanS && cleanName.includes(cleanS));
                    });
                },
                get filteredPostalCodes() {
                    if (!this.searchRegion) return this.postalCodesList;
                    const s = this.searchRegion.toLowerCase();
                    return this.postalCodesList.filter(item => 
                        (item.postal_code || '').toLowerCase().includes(s) || 
                        (item.subdistrict || '').toLowerCase().includes(s)
                    );
                },
                selectProvince(p) {
                    this.formErrors = [];
                    this.addrForm.province_id = String(p.province_id);
                    this.addrForm.provinsi = p.province;
                    this.addrForm.city_id = '';
                    this.addrForm.kota = '';
                    this.addrForm.district_id = '';
                    this.addrForm.kecamatan = '';
                    this.addrForm.kodepos = '';
                    this.postalCodesList = [];
                    this.searchRegion = '';
                    this.activeRegionTab = 'kota';
                    this.loadCities(p.province_id);
                },
                selectCity(c) {
                    this.formErrors = [];
                    this.addrForm.city_id = String(c.city_id);
                    this.addrForm.kota = (c.type ? c.type + ' ' : '') + c.city_name;
                    this.addrForm.district_id = '';
                    this.addrForm.kecamatan = '';
                    this.addrForm.kodepos = '';
                    this.postalCodesList = [];
                    this.searchRegion = '';
                    this.activeRegionTab = 'kecamatan';
                    this.loadDistricts(c.city_id);
                },
                selectDistrict(d) {
                    this.addrForm.district_id = String(d.district_id);
                    this.addrForm.kecamatan = d.district_name;
                    this.searchRegion = '';
                    this.activeRegionTab = 'kodepos';
                    this.loadPostalCodes(d.district_name, this.addrForm.kota, this.addrForm.city_id);
                    this.searchAddressLocation(false);
                },
                async loadPostalCodes(districtName, cityName, cityId) {
                    this.loadingPostalCodes = true;
                    try {
                        const params = new URLSearchParams();
                        if (districtName) params.append('district_name', districtName);
                        if (cityName) params.append('city_name', cityName);
                        if (cityId) params.append('city_id', cityId);

                        const res = await fetch('{{ route('rajaongkir.postal-codes') }}?' + params.toString());
                        const data = await res.json();
                        if (data.success && Array.isArray(data.items)) {
                            this.postalCodesList = data.items;
                            if (data.default_postal_code) {
                                this.addrForm.kodepos = data.default_postal_code;
                            }
                        }
                    } catch (e) {
                        console.error('Failed loading postal codes', e);
                    } finally {
                        this.loadingPostalCodes = false;
                    }
                },
                selectPostalCode(code) {
                    this.addrForm.kodepos = code;
                    this.regionPickerOpen = false;
                    this.searchAddressLocation(false);
                },
                geoLocating: false,
                resolvingAddress: false,
                isSearchingLocation: false,
                locationAutoFound: false,
                autoFoundLabel: '',
                searchDebounceTimer: null,
                pinAddressHint: '',
                leafletMap: null,
                leafletMarker: null,
                addrForm: { label: '', penerima: '', phone: '', provinsi: '', kota: '', kecamatan: '', province_id: '', city_id: '', district_id: '', kodepos: '', lengkap: '', detail_lainnya: '', utama: false, latitude: null, longitude: null },
                addressList: [
                    @foreach($alamats as $alamat)
                    {
                        id: {{ $alamat->id }},
                        label: {!! json_encode($alamat->label_alamat) !!},
                        penerima: {!! json_encode($alamat->penerima) !!},
                        phone: {!! json_encode($alamat->no_telepon) !!},
                        provinsi: {!! json_encode($alamat->provinsi ?? '') !!},
                        kota: {!! json_encode($alamat->kota) !!},
                        kecamatan: {!! json_encode($alamat->kecamatan ?? $alamat->district ?? '') !!},
                        province_id: '{{ $alamat->province_id ?? '' }}',
                        city_id: '{{ $alamat->city_id ?? '' }}',
                        district_id: '{{ $alamat->district_id ?? '' }}',
                        kodepos: {!! json_encode($alamat->kode_pos ?? '') !!},
                        lengkap: {!! json_encode($alamat->alamat_lengkap) !!},
                        detail_lainnya: {!! json_encode($alamat->detail_lainnya ?? '') !!},
                        utama: {{ $alamat->is_utama ? 'true' : 'false' }},
                        latitude: {{ $alamat->latitude !== null ? (float)$alamat->latitude : 'null' }},
                        longitude: {{ $alamat->longitude !== null ? (float)$alamat->longitude : 'null' }}
                    }@if(!$loop->last),@endif
                    @endforeach
                ],
                init() {
                    this.$watch('addressModalOpen', val => {
                        if (val) {
                            setTimeout(() => this.initOrRefreshMap(), 150);
                            setTimeout(() => this.initOrRefreshMap(), 400);
                        }
                    });
                },
                async loadProvinces() {
                    if (this.provinces.length > 0) return;
                    this.loadingProvinces = true;
                    try {
                        const res = await fetch('{{ route('rajaongkir.provinces') }}');
                        const data = await res.json();
                        if (data.success && Array.isArray(data.provinces)) {
                            this.provinces = data.provinces;
                        }
                    } catch (e) {
                        console.error('Failed loading provinces', e);
                    } finally {
                        this.loadingProvinces = false;
                    }
                },
                async loadCities(provinceId) {
                    if (!provinceId) {
                        this.cities = [];
                        return;
                    }
                    this.loadingCities = true;
                    try {
                        const params = new URLSearchParams({ province_id: provinceId });
                        const matchedProv = this.provinces.find(p => String(p.province_id) === String(provinceId));
                        const provName = this.addrForm.provinsi || (matchedProv ? matchedProv.province : '');
                        if (provName) params.append('province_name', provName);
                        const res = await fetch('{{ route('rajaongkir.cities') }}?' + params.toString());
                        const data = await res.json();
                        if (data.success && Array.isArray(data.cities)) {
                            this.cities = data.cities;
                        }
                    } catch (e) {
                        console.error('Failed loading cities', e);
                    } finally {
                        this.loadingCities = false;
                    }
                },
                async loadDistricts(cityId) {
                    if (!cityId) {
                        this.districts = [];
                        return;
                    }
                    this.loadingDistricts = true;
                    try {
                        const params = new URLSearchParams({ city_id: cityId });
                        if (this.addrForm.kota) params.append('city_name', this.addrForm.kota);
                        if (this.addrForm.provinsi) params.append('province_name', this.addrForm.provinsi);
                        const res = await fetch('{{ route('rajaongkir.districts') }}?' + params.toString());
                        const data = await res.json();
                        if (data.success && Array.isArray(data.districts)) {
                            this.districts = data.districts;
                        }
                    } catch (e) {
                        console.error('Failed loading districts', e);
                    } finally {
                        this.loadingDistricts = false;
                    }
                },
                openAdd() {
                    this.modalMode = 'add';
                    this.editingId = null;
                    this.formErrors = [];
                    this.pinAddressHint = '';
                    this.isSearchingLocation = false;
                    this.locationAutoFound = false;
                    this.autoFoundLabel = '';
                    this.regionPickerOpen = false;
                    this.activeRegionTab = 'provinsi';
                    this.searchRegion = '';
                    this.postalCodesList = [];
                    this.geoErrorMsg = '';
                    clearTimeout(this.searchDebounceTimer);
                    this.addrForm = {
                        label: 'Rumah',
                        penerima: '',
                        phone: '',
                        provinsi: '',
                        kota: '',
                        kecamatan: '',
                        province_id: '',
                        city_id: '',
                        district_id: '',
                        kodepos: '',
                        lengkap: '',
                        detail_lainnya: '',
                        utama: this.addressList.length === 0,
                        latitude: null,
                        longitude: null
                    };
                    this.loadProvinces();
                    this.addressModalOpen = true;
                },
                openEdit(id) {
                    const a = this.addressList.find(x => x.id === id);
                    if (!a) return;
                    this.modalMode = 'edit';
                    this.editingId = id;
                    this.formErrors = [];
                    this.pinAddressHint = '';
                    this.isSearchingLocation = false;
                    this.locationAutoFound = false;
                    this.autoFoundLabel = '';
                    this.regionPickerOpen = false;
                    this.activeRegionTab = 'provinsi';
                    this.searchRegion = '';
                    this.postalCodesList = [];
                    this.geoErrorMsg = '';
                    clearTimeout(this.searchDebounceTimer);
                    this.addrForm = {
                        label: a.label || 'Rumah',
                        penerima: a.penerima,
                        phone: a.phone,
                        provinsi: a.provinsi,
                        kota: a.kota,
                        kecamatan: a.kecamatan || '',
                        province_id: a.province_id ? String(a.province_id) : '',
                        city_id: a.city_id ? String(a.city_id) : '',
                        district_id: a.district_id ? String(a.district_id) : '',
                        kodepos: a.kodepos,
                        lengkap: a.lengkap,
                        detail_lainnya: a.detail_lainnya || '',
                        utama: a.utama,
                        latitude: a.latitude !== null && a.latitude !== undefined ? parseFloat(a.latitude) : null,
                        longitude: a.longitude !== null && a.longitude !== undefined ? parseFloat(a.longitude) : null
                    };
                    this.loadProvinces().then(() => {
                        if (a.province_id) {
                            this.loadCities(a.province_id).then(() => {
                                if (a.city_id) this.loadDistricts(a.city_id);
                            });
                        }
                    });
                    this.addressModalOpen = true;
                },
                initOrRefreshMap() {
                    const el = document.getElementById('leaflet-map-picker');
                    if (!el || typeof L === 'undefined') return;

                    const hasCoords = this.addrForm.latitude !== null && this.addrForm.longitude !== null && !isNaN(this.addrForm.latitude);
                    const defaultLat = hasCoords ? parseFloat(this.addrForm.latitude) : -7.5666;
                    const defaultLng = hasCoords ? parseFloat(this.addrForm.longitude) : 110.8290;

                    if (!this.leafletMap) {
                        this.leafletMap = L.map(el, {
                            center: [defaultLat, defaultLng],
                            zoom: hasCoords ? 16 : 13,
                            scrollWheelZoom: false
                        });

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap contributors',
                            maxZoom: 19
                        }).addTo(this.leafletMap);

                        this.leafletMarker = L.marker([defaultLat, defaultLng], {
                            draggable: true
                        }).addTo(this.leafletMap);

                        if (!hasCoords) {
                            this.leafletMarker.setOpacity(0.4);
                        }

                        this.leafletMarker.on('dragend', (e) => {
                            const pos = e.target.getLatLng();
                            this.setCoordinates(pos.lat, pos.lng);
                        });

                        this.leafletMap.on('click', (e) => {
                            this.setCoordinates(e.latlng.lat, e.latlng.lng);
                            this.leafletMarker.setLatLng(e.latlng);
                            this.leafletMarker.setOpacity(1);
                        });
                    } else {
                        this.leafletMap.setView([defaultLat, defaultLng], hasCoords ? 16 : 13);
                        this.leafletMarker.setLatLng([defaultLat, defaultLng]);
                        this.leafletMarker.setOpacity(hasCoords ? 1 : 0.4);
                    }

                    setTimeout(() => {
                        if (this.leafletMap) {
                            this.leafletMap.invalidateSize();
                        }
                    }, 250);
                },
                async setCoordinates(lat, lng) {
                    this.addrForm.latitude = Number(lat.toFixed(7));
                    this.addrForm.longitude = Number(lng.toFixed(7));
                    if (this.leafletMarker) {
                        this.leafletMarker.setOpacity(1);
                    }
                    this.resolvingAddress = true;
                    try {
                        const res = await fetch(`{{ route('alamat.reverse-geocode') }}?lat=${lat}&lng=${lng}`);
                        const data = await res.json();
                        if (data && data.success) {
                            if (data.display_name) {
                                this.pinAddressHint = data.display_name;
                            }
                            if (data.matched_region) {
                                const mr = data.matched_region;
                                if (mr.province_id && mr.province) {
                                    this.addrForm.province_id = String(mr.province_id);
                                    this.addrForm.provinsi = mr.province;
                                    await this.loadCities(mr.province_id);
                                }
                                if (mr.city_id && mr.city) {
                                    this.addrForm.city_id = String(mr.city_id);
                                    this.addrForm.kota = mr.city;
                                    await this.loadDistricts(mr.city_id);
                                }
                                if (mr.district_id) {
                                    this.addrForm.district_id = String(mr.district_id);
                                }
                                if (mr.district) {
                                    this.addrForm.kecamatan = mr.district;
                                }
                                if (mr.postal_code) {
                                    this.addrForm.kodepos = mr.postal_code;
                                }
                                this.formErrors = [];
                            } else if (!this.addrForm.kodepos && data.postcode) {
                                this.addrForm.kodepos = data.postcode;
                            }
                        }
                    } catch (err) {
                        // Non-blocking reverse geocoding
                    } finally {
                        this.resolvingAddress = false;
                    }
                },
                applyMapCoordinates(lat, lng, zoom = 16) {
                    if (!this.leafletMap) {
                        this.initOrRefreshMap();
                    }
                    this.setCoordinates(lat, lng);
                    if (this.leafletMap) {
                        this.leafletMap.setView([lat, lng], zoom);
                        if (this.leafletMarker) {
                            this.leafletMarker.setLatLng([lat, lng]);
                            this.leafletMarker.setOpacity(1);
                        }
                        setTimeout(() => {
                            if (this.leafletMap) this.leafletMap.invalidateSize();
                        }, 100);
                    }
                    this.$nextTick(() => {
                        if (this.$refs.mapBox) {
                            this.$refs.mapBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    });
                },
                async fallbackIpLocation(onDoneError, isPermissionError = false) {
                    try {
                        const res = await fetch('{{ route('alamat.ip-location') }}');
                        const data = await res.json();
                        if (data && data.success && data.latitude && data.longitude) {
                            this.geoLocating = false;
                            this.applyMapCoordinates(Number(data.latitude), Number(data.longitude), 15);
                            const area = data.city ? ' (' + data.city + ')' : '';
                            this.geoErrorMsg = isPermissionError
                                ? 'Lokasi presisi browser/Windows tidak tersedia. Peta otomatis diarahkan ke perkiraan area Anda' + area + ' — geser pin merah untuk titik rumah yang tepat.'
                                : 'Lokasi presisi GPS tidak tersedia. Peta diarahkan ke perkiraan area Anda' + area + ' — geser pin merah untuk titik rumah yang tepat.';
                            return true;
                        }
                    } catch (e) {
                        // Ignore and show manual guidance
                    }
                    onDoneError();
                    return false;
                },
                getCurrentLocation() {
                    this.geoErrorMsg = '';
                    if (!navigator.geolocation) {
                        this.geoLocating = true;
                        this.fallbackIpLocation(() => {
                            this.geoLocating = false;
                            this.geoErrorMsg = 'Browser Anda tidak mendukung deteksi lokasi otomatis. Silakan klik atau geser pin merah pada peta.';
                        });
                        return;
                    }
                    this.geoLocating = true;

                    const onSuccess = (pos) => {
                        this.geoLocating = false;
                        this.geoErrorMsg = '';
                        this.applyMapCoordinates(pos.coords.latitude, pos.coords.longitude, 16);
                    };

                    const onFinalError = async (err) => {
                        if (err && (err.code === 1 || err.code === 2 || err.code === 3)) {
                            await this.fallbackIpLocation(() => {
                                this.geoLocating = false;
                                if (err.code === 1) {
                                    this.geoErrorMsg = 'Izin akses lokasi ditolak oleh browser/Windows dan lokasi jaringan gagal dimuat. Silakan klik atau geser pin merah langsung pada peta.';
                                } else if (err.code === 2) {
                                    this.geoErrorMsg = 'Layanan lokasi tidak tersedia di perangkat Anda. Silakan klik atau geser pin merah pada peta.';
                                } else {
                                    this.geoErrorMsg = 'Waktu pencarian lokasi habis. Silakan klik atau geser pin merah langsung pada peta.';
                                }
                            }, err.code === 1);
                            return;
                        }

                        this.geoLocating = false;
                        this.geoErrorMsg = 'Gagal mendeteksi lokasi otomatis. Silakan klik atau geser pin merah pada peta.';
                    };

                    // Coba high accuracy dulu, jika unavailable/timeout fallback ke akurasi jaringan, lalu IP geolocation
                    navigator.geolocation.getCurrentPosition(
                        onSuccess,
                        (err) => {
                            if (err && (err.code === 2 || err.code === 3)) {
                                navigator.geolocation.getCurrentPosition(
                                    onSuccess,
                                    onFinalError,
                                    { enableHighAccuracy: false, timeout: 4500, maximumAge: 300000 }
                                );
                            } else {
                                onFinalError(err);
                            }
                        },
                        { enableHighAccuracy: true, timeout: 4500, maximumAge: 60000 }
                    );
                },
                clearPin() {
                    this.addrForm.latitude = null;
                    this.addrForm.longitude = null;
                    this.pinAddressHint = '';
                    if (this.leafletMarker) {
                        this.leafletMarker.setOpacity(0.4);
                    }
                },
                onProvinceChange() {
                    const selected = this.provinces.find(p => String(p.province_id) === String(this.addrForm.province_id));
                    this.addrForm.provinsi = selected ? selected.province : '';
                    this.addrForm.city_id = '';
                    this.addrForm.kota = '';
                    if (this.addrForm.province_id) {
                        this.loadCities(this.addrForm.province_id);
                    } else {
                        this.cities = [];
                    }
                },
                onCityChange() {
                    const selected = this.cities.find(c => String(c.city_id) === String(this.addrForm.city_id));
                    if (selected) {
                        this.addrForm.kota = (selected.type ? selected.type + ' ' : '') + selected.city_name;
                        if (selected.postal_code && !this.addrForm.kodepos) {
                            this.addrForm.kodepos = selected.postal_code;
                        }
                        this.searchAddressLocation(false);
                    } else {
                        this.addrForm.kota = '';
                    }
                },
                onAddressInput() {
                    clearTimeout(this.searchDebounceTimer);
                    this.locationAutoFound = false;
                    const text = (this.addrForm.lengkap || '').trim();
                    if (text.length < 3) return;

                    this.searchDebounceTimer = setTimeout(() => {
                        this.searchAddressLocation(false);
                    }, 700);
                },
                async searchAddressLocation(isManual = false) {
                    const jalan = (this.addrForm.lengkap || '').trim();
                    const kec = (this.addrForm.kecamatan || '').trim();
                    const kota = (this.addrForm.kota || '').trim();
                    const prov = (this.addrForm.provinsi || '').trim();

                    if (!jalan && !kec && !kota) return;

                    this.isSearchingLocation = true;
                    this.locationAutoFound = false;

                    try {
                        const params = new URLSearchParams();
                        if (jalan) params.append('jalan', jalan);
                        if (kec) params.append('kecamatan', kec);
                        if (kota) params.append('kota', kota);
                        if (prov) params.append('provinsi', prov);

                        const res = await fetch('{{ route('alamat.geocode') }}?' + params.toString());
                        const data = await res.json();

                        if (data && data.success && data.found) {
                            const lat = parseFloat(data.latitude);
                            const lon = parseFloat(data.longitude);
                            this.addrForm.latitude = Number(lat.toFixed(7));
                            this.addrForm.longitude = Number(lon.toFixed(7));
                            this.pinAddressHint = data.display_name;
                            this.autoFoundLabel = data.display_name;
                            this.locationAutoFound = true;

                            if (this.leafletMap) {
                                const targetZoom = jalan ? 16 : 13;
                                this.leafletMap.setView([lat, lon], targetZoom);
                                if (this.leafletMarker) {
                                    this.leafletMarker.setLatLng([lat, lon]);
                                    this.leafletMarker.setOpacity(1);
                                }
                                setTimeout(() => {
                                    if (this.leafletMap) this.leafletMap.invalidateSize();
                                }, 150);
                            }
                        } else if (isManual) {
                            this.geoErrorMsg = 'Lokasi jalan belum ditemukan otomatis di peta. Anda dapat langsung mengklik atau menggeser pin merah pada peta.';
                        }
                    } catch (e) {
                        console.error('Geocoding search failed', e);
                    } finally {
                        this.isSearchingLocation = false;
                    }
                },
                showFormError(message, focusRef = null) {
                    this.formErrors = [message];
                    this.$nextTick(() => {
                        if (this.$refs.modalBody) {
                            this.$refs.modalBody.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        if (focusRef && this.$refs[focusRef]) {
                            this.$refs[focusRef].focus({ preventScroll: true });
                        }
                    });
                },
                submitModalForm() {
                    this.formErrors = [];
                    const p = (this.addrForm.penerima || '').trim();
                    const ph = (this.addrForm.phone || '').trim();
                    const l = (this.addrForm.lengkap || '').trim();
                    const provId = this.addrForm.province_id;
                    const cityId = this.addrForm.city_id;

                    if (!p) {
                        this.showFormError('Nama penerima wajib diisi.', 'penerimaInput');
                        return;
                    }
                    if (!ph) {
                        this.showFormError('Nomor telepon wajib diisi.', 'phoneInput');
                        return;
                    }
                    if (!/^(\+62|62|08)[0-9]{8,13}$/.test(ph)) {
                        this.showFormError('Nomor telepon harus diawali 08 atau +62 (10 - 15 digit).', 'phoneInput');
                        return;
                    }
                    if (!provId) {
                        this.showFormError('Provinsi wajib dipilih.');
                        return;
                    }
                    if (!cityId) {
                        this.showFormError('Kabupaten/Kota wajib dipilih.');
                        return;
                    }
                    if (!l) {
                        this.showFormError('Alamat lengkap wajib diisi.', 'lengkapInput');
                        return;
                    }

                    this.saving = true;
                    const isEdit = this.modalMode === 'edit' && this.editingId;
                    const url = isEdit ? '{{ url('/alamat') }}/' + this.editingId : '{{ route('alamat.store') }}';
                    const method = isEdit ? 'PUT' : 'POST';

                    fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            label_alamat: this.addrForm.label || 'Rumah',
                            penerima: this.addrForm.penerima,
                            no_telepon: this.addrForm.phone,
                            provinsi: this.addrForm.provinsi,
                            kota: this.addrForm.kota,
                            kecamatan: this.addrForm.kecamatan || null,
                            district_id: this.addrForm.district_id ? parseInt(this.addrForm.district_id) : null,
                            province_id: this.addrForm.province_id ? parseInt(this.addrForm.province_id) : null,
                            city_id: this.addrForm.city_id ? parseInt(this.addrForm.city_id) : null,
                            kode_pos: this.addrForm.kodepos,
                            alamat_lengkap: this.addrForm.lengkap,
                            detail_lainnya: this.addrForm.detail_lainnya || null,
                            latitude: this.addrForm.latitude ? parseFloat(this.addrForm.latitude) : null,
                            longitude: this.addrForm.longitude ? parseFloat(this.addrForm.longitude) : null,
                            is_utama: !!this.addrForm.utama
                        })
                    })
                    .then(async res => {
                        const data = await res.json().catch(() => ({}));
                        this.saving = false;
                        if (res.ok && data.success) {
                            window.location.reload();
                        } else if (data.errors) {
                            const firstErr = Object.values(data.errors).flat()[0];
                            this.showFormError(firstErr || 'Periksa kembali data alamat Anda.');
                        } else {
                            this.showFormError(data.message || 'Gagal menyimpan alamat.');
                        }
                    })
                    .catch(() => {
                        this.saving = false;
                        this.showFormError('Gagal menghubungi server.');
                    });
                }
            };
        }
    </script>
