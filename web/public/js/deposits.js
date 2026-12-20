(() => {
  const form = document.querySelector('[data-deposit-form]');
  if (!form) return;
  const list = form.querySelector('[data-items]');
  const template = document.querySelector('[data-item-template]');
  const add = form.querySelector('[data-add]');
  const money = n => 'Rp' + n.toLocaleString('id-ID');
  const rows = () => [...list.querySelectorAll('[data-item]')];
  function update() {
    const items = rows(); let total = 0;
    const chosen = items.map(x=>x.querySelector('[data-kind]').value).filter(Boolean);
    items.forEach((row,i) => {
      const kind = row.querySelector('[data-kind]'), weight = row.querySelector('[data-weight]'), photo = row.querySelector('[data-photo]');
      kind.name = `items[${i}][jenis_id]`; weight.name = `items[${i}][berat]`; photo.name = `items[${i}][foto]`;
      row.querySelector('[data-item-title]').textContent = `Jenis ${i+1}`;
      row.querySelector('[data-remove]').disabled = items.length === 1;
      [...kind.options].forEach(o=>o.disabled=!!o.value && o.value!==kind.value && chosen.includes(o.value));
      kind.setCustomValidity(kind.value && chosen.filter(x=>x===kind.value).length>1?'Jenis sampah tidak boleh sama.':'');
      const cents = Math.round((Number(weight.value)||0)*100), rate=Number(kind.selectedOptions[0]?.dataset.rate)||0;
      const value=Math.max(0,Math.floor((cents*rate+50)/100)); total+=value;
      row.querySelector('[data-subtotal]').textContent=money(value);
    });
    form.querySelector('[data-total]').textContent=money(total);
    add.disabled=items.length>=5 || items.length>=template.content.querySelectorAll('option[data-rate]').length;
  }
  function clearPreview(row) {const img=row.querySelector('[data-preview]');if(img.dataset.url) URL.revokeObjectURL(img.dataset.url);delete img.dataset.url;img.removeAttribute('src');img.hidden=true;}
  list.addEventListener('input',update);
  list.addEventListener('change', e=>{
    if(e.target.matches('[data-photo]')){const row=e.target.closest('[data-item]');clearPreview(row);const file=e.target.files[0];e.target.setCustomValidity(file && file.size>2*1024*1024?'Foto maksimal 2 MB.':'');if(file && ['image/jpeg','image/png','image/webp'].includes(file.type)&&file.size<=2*1024*1024){const img=row.querySelector('[data-preview]');img.dataset.url=URL.createObjectURL(file);img.src=img.dataset.url;img.hidden=false;}}
    update();
  });
  list.addEventListener('click',e=>{const btn=e.target.closest('[data-remove]');if(btn&&rows().length>1){const row=btn.closest('[data-item]');clearPreview(row);row.remove();update();}});
  add.addEventListener('click',()=>{if(!add.disabled){list.append(template.content.cloneNode(true));update();}});
  update();
})();
