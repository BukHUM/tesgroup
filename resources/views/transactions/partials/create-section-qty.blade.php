<div>
    <label for="qty" class="{{ $fl }}">จำนวนถัง ขึ้น–ลง</label>
    <input type="number" id="qty" name="qty" value="{{ old('qty', 0) }}" min="0"
           class="{{ $fc }} @error('qty') border-red-500 @enderror">
    @error('qty')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
</div>
