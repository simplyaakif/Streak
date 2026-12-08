<div class="flex flex-col gap-3 py-4">
    <label class="flex items-start gap-2" for="allow_installments">
        <input class="mt-1" type="checkbox" id="allow_installments" wire:model="course.allow_installments">
        <span>
            <span class="font-medium text-gray-900">Allow installments</span>
            <span class="block text-sm text-gray-500">When off, the fee is collected as a single payment and no further recoveries can be added to the admission.</span>
        </span>
    </label>
    <div class="validation-message">{{ $errors->first('course.allow_installments') }}</div>

    <label class="flex items-start gap-2" for="allow_discount">
        <input class="mt-1" type="checkbox" id="allow_discount" wire:model="course.allow_discount">
        <span>
            <span class="font-medium text-gray-900">Allow discount</span>
            <span class="block text-sm text-gray-500">When off, staff cannot change the course fee while creating or editing an admission.</span>
        </span>
    </label>
    <div class="validation-message">{{ $errors->first('course.allow_discount') }}</div>
</div>
