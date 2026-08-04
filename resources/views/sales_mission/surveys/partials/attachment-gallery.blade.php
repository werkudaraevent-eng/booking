@if($survey->visit_photo_path || $survey->business_card_path)
    @php($attachmentIdentifier = $survey->url_slug ?: $survey->survey_token)
    <section class="mt-8">
        <h3 class="text-base font-semibold text-indigo-700 mb-4">Visit Attachments</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @if($survey->visit_photo_path)
                <a href="{{ route('sales_mission.surveys.public.attachment', ['identifier' => $attachmentIdentifier, 'type' => 'visit-photo']) }}"
                   target="_blank" rel="noopener noreferrer" class="block border border-slate-200 rounded-lg overflow-hidden bg-slate-50 hover:border-indigo-300 transition-colors">
                    <img src="{{ route('sales_mission.surveys.public.attachment', ['identifier' => $attachmentIdentifier, 'type' => 'visit-photo']) }}"
                         alt="Visit documentation" loading="lazy" class="w-full aspect-video object-cover">
                    <span class="block px-4 py-3 text-sm font-medium text-gray-700">Visit Photo</span>
                </a>
            @endif

            @if($survey->business_card_path)
                <a href="{{ route('sales_mission.surveys.public.attachment', ['identifier' => $attachmentIdentifier, 'type' => 'business-card']) }}"
                   target="_blank" rel="noopener noreferrer" class="block border border-slate-200 rounded-lg overflow-hidden bg-slate-50 hover:border-indigo-300 transition-colors">
                    <img src="{{ route('sales_mission.surveys.public.attachment', ['identifier' => $attachmentIdentifier, 'type' => 'business-card']) }}"
                         alt="Business card" loading="lazy" class="w-full aspect-video object-contain">
                    <span class="block px-4 py-3 text-sm font-medium text-gray-700">Business Card</span>
                </a>
            @endif
        </div>
    </section>
@endif
