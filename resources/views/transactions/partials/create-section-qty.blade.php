<x-transaction-form-field label="จำนวนถัง ขึ้น–ลง" icon="fa-layer-group" :required="true" for="qty">
    <input type="number" id="qty" name="qty" value="{{ $txv('qty', 0) }}" min="0"
           class="{{ $fc }} @error('qty') border-red-500 @enderror">
    @error('qty')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
</x-transaction-form-field>
