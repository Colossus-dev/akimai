import { useRef, useState } from 'react';
import { FileUp } from 'lucide-react';
import { fmtSize } from '../../../lib/format';

export default function FileDropzone({ file, onFile, accept = '.pdf,.docx,.xlsx,.png,.jpg,.jpeg,.tif,.tiff,.webp' }) {
  const ref = useRef(null);
  const [over, setOver] = useState(false);

  return (
    <div
      onClick={() => ref.current?.click()}
      onDragOver={(e) => { e.preventDefault(); setOver(true); }}
      onDragLeave={() => setOver(false)}
      onDrop={(e) => { e.preventDefault(); setOver(false); e.dataTransfer.files[0] && onFile(e.dataTransfer.files[0]); }}
      className={`flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed px-6 py-10 text-center transition ${over ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-slate-50 hover:border-brand-500'}`}
    >
      <FileUp className="h-9 w-9 text-brand-600" />
      {file ? (
        <p className="text-sm font-medium text-slate-800">{file.name} <span className="font-normal text-slate-500">· {fmtSize(file.size)}</span></p>
      ) : (
        <>
          <p className="text-sm font-medium text-slate-700">Перетащите файл или нажмите для выбора</p>
          <p className="text-xs text-slate-500">PDF, DOCX, XLSX, JPG, PNG, TIFF · до 25 МБ</p>
        </>
      )}
      <input ref={ref} type="file" accept={accept} className="hidden" onChange={(e) => e.target.files[0] && onFile(e.target.files[0])} />
    </div>
  );
}
