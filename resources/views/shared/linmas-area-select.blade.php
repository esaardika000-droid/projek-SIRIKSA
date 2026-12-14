@pushOnce('scripts')
    <script>
        document.querySelectorAll('[data-searchable-select]').forEach((select) => {
            const search = select.closest('[data-searchable-control]')?.querySelector('[data-select-search]');
            if (!search) {
                return;
            }

            const filterOptions = () => {
                const term = search.value.trim().toLocaleLowerCase();
                select.querySelectorAll('option').forEach((option) => {
                    option.hidden = Boolean(term)
                        && option.value !== ''
                        && !option.textContent.toLocaleLowerCase().includes(term);
                });
                select.querySelectorAll('optgroup').forEach((group) => {
                    group.hidden = Array.from(group.querySelectorAll('option')).every((option) => option.hidden);
                });
            };

            search.addEventListener('input', filterOptions);
            select.addEventListener('optionsupdated', filterOptions);
            filterOptions();
        });

        document.querySelectorAll('[data-linmas-area-form]').forEach((form) => {
            const kecamatanSelect = form.querySelector('[data-kecamatan-select]');
            const wilayahSelect = form.querySelector('[data-wilayah-select]');
            const wilayahSearch = wilayahSelect.closest('[data-searchable-control]')?.querySelector('[data-select-search]');
            const errorMessage = form.querySelector('[data-area-error]');
            const urlTemplate = form.dataset.areaUrlTemplate;
            const emptyOptionLabel = wilayahSelect.querySelector('option[value=""]')?.textContent ?? 'Pilih desa/kelurahan';
            let loadSequence = 0;

            const loadWilayah = async (kecamatanId, selectedWilayahId = '') => {
                const sequence = ++loadSequence;
                wilayahSelect.replaceChildren(new Option(emptyOptionLabel, ''));
                wilayahSelect.disabled = true;
                if (wilayahSearch) {
                    wilayahSearch.disabled = true;
                }
                if (errorMessage) {
                    errorMessage.textContent = '';
                }

                if (!kecamatanId) {
                    wilayahSelect.removeAttribute('data-area-transition');
                    wilayahSelect.dispatchEvent(new Event('optionsupdated'));
                    return;
                }

                wilayahSelect.dataset.areaTransition = 'loading';

                try {
                    const response = await fetch(urlTemplate.replace('__KECAMATAN__', encodeURIComponent(kecamatanId)), {
                        headers: { Accept: 'application/json' },
                    });

                    if (!response.ok) {
                        throw new Error(`Permintaan wilayah gagal (${response.status}).`);
                    }

                    const wilayah = await response.json();
                    if (sequence !== loadSequence) {
                        return;
                    }

                    ['desa', 'kelurahan'].forEach((jenis) => {
                        const entries = wilayah.filter((item) => item.jenis === jenis);
                        if (!entries.length) {
                            return;
                        }

                        const group = document.createElement('optgroup');
                        group.label = jenis === 'desa' ? 'Desa' : 'Kelurahan';
                        entries.forEach((item) => {
                            const option = new Option(item.nama, item.id);
                            option.selected = String(item.id) === String(selectedWilayahId);
                            group.append(option);
                        });
                        wilayahSelect.append(group);
                    });

                    wilayahSelect.disabled = false;
                    if (wilayahSearch) {
                        wilayahSearch.disabled = false;
                    }
                    wilayahSelect.dataset.areaTransition = 'ready';
                    wilayahSelect.dispatchEvent(new Event('optionsupdated'));
                } catch (error) {
                    if (sequence !== loadSequence) {
                        return;
                    }

                    wilayahSelect.removeAttribute('data-area-transition');
                    if (errorMessage) {
                        errorMessage.textContent = 'Daftar desa/kelurahan gagal dimuat. Silakan pilih kecamatan kembali.';
                    }
                    console.error('Gagal memuat daftar wilayah Linmas.', error);
                }
            };

            kecamatanSelect.addEventListener('change', () => {
                if (wilayahSearch) {
                    wilayahSearch.value = '';
                }
                loadWilayah(kecamatanSelect.value);
            });

            if (kecamatanSelect.value) {
                loadWilayah(kecamatanSelect.value, wilayahSelect.dataset.selectedWilayah);
            }
        });
    </script>
@endPushOnce
