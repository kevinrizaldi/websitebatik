    <script>
        function pesananPage() {
            return {
                activeTab: 'semua',
                searchQuery: '',
                trackingModalOpen: false,
                detailModalOpen: false,
                reviewModalOpen: false,
                selectedOrder: null,
                reviewOrder: null,
                reviewItem: null,
                reviewDrafts: {},
                reviewTags: [
                    'Kualitas bahan sangat baik',
                    'Jahitan rapi',
                    'Warna sesuai foto',
                    'Ukuran pas di badan',
                    'Pengiriman cepat',
                    'Kemasan ramah lingkungan'
                ],
                orders: @json($ordersData),
                nowTime: Date.now(),

                init() {
                    setInterval(() => {
                        this.nowTime = Date.now();
                    }, 1000);
                },

                getBatasBayar(order) {
                    if (!order.deadlineTimestamp) {
                        return order.batasBayarText || 'Waktu pembayaran telah habis';
                    }
                    const diff = Math.floor((order.deadlineTimestamp - this.nowTime) / 1000);
                    if (diff <= 0) {
                        return 'Waktu pembayaran telah habis';
                    }
                    const hours = Math.floor(diff / 3600);
                    const minutes = Math.floor((diff % 3600) / 60);
                    const seconds = diff % 60;
                    if (hours > 0) {
                        return `${String(hours).padStart(2, '0')} jam ${String(minutes).padStart(2, '0')} menit`;
                    }
                    return `${String(minutes).padStart(2, '0')} menit ${String(seconds).padStart(2, '0')} detik`;
                },

                get filteredOrders() {
                    return this.orders.filter(order => {
                        const matchTab = (this.activeTab === 'semua') || (order.status === this.activeTab);
                        const q = this.searchQuery.trim().toLowerCase();
                        if (!q) return matchTab;
                        const matchId = (order.id || '').toLowerCase().includes(q);
                        const matchName = (order.nama || '').toLowerCase().includes(q);
                        return matchTab && (matchId || matchName);
                    });
                },

                get counts() {
                    return {
                        semua: this.orders.length,
                        menunggu_pembayaran: this.orders.filter(o => o.status === 'menunggu_pembayaran').length,
                        menunggu_diproses: this.orders.filter(o => o.status === 'menunggu_diproses').length,
                        diproses: this.orders.filter(o => o.status === 'diproses').length,
                        dikirim: this.orders.filter(o => o.status === 'dikirim').length,
                        selesai: this.orders.filter(o => o.status === 'selesai').length,
                        dibatalkan: this.orders.filter(o => o.status === 'dibatalkan').length
                    };
                },

                formatRupiah(num) {
                    return 'Rp ' + Number(num).toLocaleString('id-ID');
                },

                copyText(txt) {
                    if (!txt) return;
                    navigator.clipboard.writeText(txt);
                    window.dispatchEvent(new CustomEvent('show-toast', { detail: 'Berhasil disalin: ' + txt }));
                },

                showToast(msg) {
                    if (!msg) return;
                    window.dispatchEvent(new CustomEvent('show-toast', { detail: msg }));
                },

                openTracking(order) {
                    this.selectedOrder = order;
                    this.trackingModalOpen = true;
                },

                openDetail(order) {
                    this.selectedOrder = order;
                    this.detailModalOpen = true;
                },

                openReview(order, item) {
                    this.reviewOrder = order;
                    this.reviewItem = item;
                    this.reviewDrafts = {
                        [item.produk_id]: {
                            rating: 5,
                            comment: '',
                            tags: [],
                            photos: [],
                            photoPreviews: [],
                            submitting: false,
                            error: ''
                        }
                    };
                    this.reviewModalOpen = true;
                },

                closeReviewModal() {
                    this.reviewModalOpen = false;
                    Object.values(this.reviewDrafts || {}).forEach(draft => {
                        if (draft && Array.isArray(draft.photoPreviews)) {
                            draft.photoPreviews.forEach(url => URL.revokeObjectURL(url));
                        }
                    });
                },

                addReviewPhotos(produkId, event) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft) return;
                    if (!Array.isArray(draft.photos)) draft.photos = [];
                    if (!Array.isArray(draft.photoPreviews)) draft.photoPreviews = [];

                    const inputFiles = Array.from(event?.target?.files || []);
                    if (!inputFiles.length) return;

                    const remainingSlots = 3 - draft.photos.length;
                    if (remainingSlots <= 0) {
                        event.target.value = '';
                        return;
                    }

                    draft.error = '';
                    const toAdd = inputFiles.slice(0, remainingSlots);
                    for (const file of toAdd) {
                        if (!file.type.startsWith('image/')) {
                            draft.error = 'Hanya file gambar (JPG, PNG, WebP) yang diizinkan.';
                            continue;
                        }
                        if (file.size > 5 * 1024 * 1024) {
                            draft.error = `Ukuran foto ${file.name} melebihi 5 MB.`;
                            continue;
                        }
                        draft.photos.push(file);
                        draft.photoPreviews.push(URL.createObjectURL(file));
                    }
                    event.target.value = '';
                },

                removeReviewPhoto(produkId, photoIndex) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft || !Array.isArray(draft.photos)) return;

                    if (draft.photoPreviews && draft.photoPreviews[photoIndex]) {
                        URL.revokeObjectURL(draft.photoPreviews[photoIndex]);
                    }
                    draft.photos.splice(photoIndex, 1);
                    draft.photoPreviews.splice(photoIndex, 1);
                },

                toggleReviewTag(produkId, tag) {
                    const draft = this.reviewDrafts[produkId];
                    if (!draft) return;
                    if (!Array.isArray(draft.tags)) draft.tags = [];
                    const idx = draft.tags.indexOf(tag);
                    if (idx > -1) {
                        draft.tags.splice(idx, 1);
                    } else {
                        draft.tags.push(tag);
                    }
                },

                async submitItemReview(item) {
                    const draft = this.reviewDrafts[item.produk_id];
                    if (!draft || draft.submitting) return;
                    draft.error = '';
                    if (!draft.comment || draft.comment.trim().length < 3) {
                        draft.error = 'Komentar minimal 3 karakter.';
                        return;
                    }
                    draft.submitting = true;
                    const form = new FormData();
                    form.append('produk_id', item.produk_id);
                    form.append('order_code', this.reviewOrder.id);
                    form.append('rating', draft.rating);
                    form.append('comment', draft.comment.trim());

                    if (Array.isArray(draft.tags) && draft.tags.length > 0) {
                        draft.tags.forEach(t => {
                            form.append('tags[]', t);
                        });
                    }

                    if (Array.isArray(draft.photos) && draft.photos.length > 0) {
                        draft.photos.forEach(file => {
                            form.append('photos[]', file);
                        });
                        // Kompatibilitas field single 'image'
                        form.append('image', draft.photos[0]);
                    }

                    try {
                        const res = await fetch(@json(route('ulasan.store')), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: form,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || data.success === false) {
                            draft.error = data.message || 'Gagal mengirim ulasan. Coba lagi.';
                            return;
                        }

                        // Bebaskan memory ObjectURL
                        if (Array.isArray(draft.photoPreviews)) {
                            draft.photoPreviews.forEach(url => URL.revokeObjectURL(url));
                        }

                        const reviewPayload = {
                            rating: draft.rating,
                            comment: draft.comment.trim(),
                            tags: Array.isArray(draft.tags) ? [...draft.tags] : []
                        };
                        item.reviewed = true;
                        item.review = reviewPayload;
                        (this.reviewOrder?.items || []).forEach(i => {
                            if (i.produk_id === item.produk_id) {
                                i.reviewed = true;
                                i.review = reviewPayload;
                            }
                        });
                        (this.reviewOrder?.reviewItems || []).forEach(i => {
                            if (i.produk_id === item.produk_id) {
                                i.reviewed = true;
                                i.review = reviewPayload;
                            }
                        });
                        delete this.reviewDrafts[item.produk_id];
                        window.dispatchEvent(new CustomEvent('show-toast', { detail: data.message || 'Ulasan berhasil dikirim.' }));
                        this.reviewModalOpen = false;
                    } catch (e) {
                        draft.error = 'Tidak bisa terhubung. Periksa koneksi lalu coba lagi.';
                    } finally {
                        draft.submitting = false;
                    }
                },

                submitReview() {
                    const firstPending = (this.reviewOrder?.reviewItems || this.reviewOrder?.items || []).find(i => !i.reviewed && this.reviewDrafts[i.produk_id]);
                    if (firstPending) this.submitItemReview(firstPending);
                }
            };
        }

        document.addEventListener('alpine:init', () => {
            Alpine.data('pesananPage', pesananPage);
        });
    </script>
