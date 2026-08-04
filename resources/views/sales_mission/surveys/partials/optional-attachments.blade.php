<fieldset class="border border-slate-200 rounded-lg p-5 pt-3 shadow-sm hover:shadow-md transition-shadow duration-200 ease-in-out">
    <legend class="text-base font-semibold text-indigo-700 px-2 py-1 bg-slate-50 rounded-md tracking-wide">
        Visit Attachments <span class="text-xs font-normal text-gray-500">(Optional)</span>
    </legend>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-4">
        <div>
            <label for="visit_photo" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1.5">Visit Photo</label>
            <input type="file" id="visit_photo" name="visit_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   data-image-preview="visit_photo_preview"
                   class="block w-full text-sm text-gray-600 border border-gray-300 rounded-md cursor-pointer bg-white file:border-0 file:border-r file:border-gray-200 file:bg-slate-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-50">
            <p class="mt-1.5 text-xs text-gray-500">JPG, PNG, or WebP; maximum 5 MB.</p>
            @error('visit_photo') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            <img id="visit_photo_preview" alt="Visit photo preview" class="hidden mt-3 w-full aspect-video object-cover rounded-md border border-slate-200">
        </div>

        <div>
            <label for="business_card" class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1.5">Business Card</label>
            <input type="file" id="business_card" name="business_card" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   data-image-preview="business_card_preview"
                   class="block w-full text-sm text-gray-600 border border-gray-300 rounded-md cursor-pointer bg-white file:border-0 file:border-r file:border-gray-200 file:bg-slate-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-50">
            <p class="mt-1.5 text-xs text-gray-500">JPG, PNG, or WebP; maximum 5 MB.</p>
            @error('business_card') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
            <img id="business_card_preview" alt="Business card preview" class="hidden mt-3 w-full aspect-video object-contain rounded-md border border-slate-200 bg-slate-50">
        </div>
    </div>
</fieldset>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-image-preview]').forEach((input) => {
                input.addEventListener('change', () => {
                    const preview = document.getElementById(input.dataset.imagePreview);
                    const file = input.files?.[0];

                    if (!preview || !file) {
                        preview?.classList.add('hidden');
                        return;
                    }

                    preview.src = URL.createObjectURL(file);
                    preview.classList.remove('hidden');
                    preview.addEventListener('load', () => URL.revokeObjectURL(preview.src), { once: true });
                });
            });
        });
    </script>
@endonce
