import re

def chunk_by_paragraphs(text: str, max_chars: int = 1800, overlap_paras: int = 1) -> list[str]:
    paras = [p.strip() for p in re.split(r"\n\s*\n+", text) if p.strip()]
    chunks = []
    cur = []
    cur_len = 0

    for p in paras:
        if cur_len + len(p) + 2 > max_chars and cur:
            chunks.append("\n\n".join(cur))

            # overlap: conserva ultimos N párrafos
            if overlap_paras > 0:
                cur = cur[-overlap_paras:]
                cur_len = sum(len(x) for x in cur) + 2 * (len(cur) - 1)
            else:
                cur = []
                cur_len = 0

        cur.append(p)
        cur_len += len(p) + 2

    if cur:
        chunks.append("\n\n".join(cur))

    return chunks

def has_faq_markers(text: str) -> bool:
    '''
    Devuelve True solo si detecta un patrón "real" con al menos un bloque FAQ válido.
    
    Criterio robusto:
    - Dividir por ===FAQ===
    - Al menos 1 bloque debe contener tanto =Q=: como =A=:
    '''
    blocks = re.split(r"===FAQ===", text)
    
    for block in blocks:
        block = block.strip()
        if not block:
            continue
        
        # Verificar que este bloque tenga ambas marcas
        if "=Q=:" in block and "=A=:" in block:
            return True
    
    return False

def chunk_by_faq_markers(text: str, max_chars: int = 1800) -> list[str]:
    '''
    Parte el texto en bloques por ===FAQ===
    
    Para cada bloque:
    - buscar =Q=: y =A=:
    - si faltan, descartar ese bloque
    - construir chunk como: pregunta + "\n\n" + respuesta (sin marcas)
    
    Protección:
    - si el chunk sale enorme (respuesta muy larga), partirlo en subchunks manteniendo la pregunta.
    '''
    # Dividir por ===FAQ===
    blocks = re.split(r"===FAQ===", text)
    chunks = []
    
    for block in blocks:
        block = block.strip()
        if not block:
            continue
        
        # Buscar pregunta y respuesta
        q_match = re.search(r"=Q=:\s*(.*?)(?==A=:|$)", block, re.DOTALL)
        a_match = re.search(r"=A=:\s*(.*?)$", block, re.DOTALL)
        
        # Descartar si falta alguno
        if not q_match or not a_match:
            continue
        
        question = q_match.group(1).strip()
        answer = a_match.group(1).strip()
        
        # Construir el chunk básico
        basic_chunk = f"{question}\n\n{answer}"
        
        # Si no excede el límite, agregar directamente
        if len(basic_chunk) <= max_chars:
            chunks.append(basic_chunk)
        else:
            # Respuesta muy larga: partir en subchunks manteniendo la pregunta
            # Dividir la respuesta en párrafos
            answer_paras = [p.strip() for p in re.split(r"\n\s*\n+", answer) if p.strip()]
            
            current_answer_parts = []
            current_len = len(question) + 2  # pregunta + "\n\n"
            
            for para in answer_paras:
                para_len = len(para) + 2  # párrafo + "\n\n"
                
                # Si agregar este párrafo excede el límite y ya tenemos contenido
                if current_len + para_len > max_chars and current_answer_parts:
                    # Guardar el chunk actual
                    chunk_answer = "\n\n".join(current_answer_parts)
                    chunks.append(f"{question}\n\n{chunk_answer}")
                    
                    # Reiniciar para el siguiente subchunk
                    current_answer_parts = []
                    current_len = len(question) + 2
                
                current_answer_parts.append(para)
                current_len += para_len
            
            # Agregar el último subchunk si queda algo
            if current_answer_parts:
                chunk_answer = "\n\n".join(current_answer_parts)
                chunks.append(f"{question}\n\n{chunk_answer}")
    
    return chunks

def create_chunks(text: str, max_chars: int = 1800, overlap_paras: int = 1) -> list[str]:
    '''
    Función principal que decide la estrategia de chunking:
    - Si detecta marcas FAQ reales, usa chunk_by_faq_markers
    - Si no, usa chunk_by_paragraphs
    '''
    if has_faq_markers(text):
        return chunk_by_faq_markers(text, max_chars)
    else:
        return chunk_by_paragraphs(text, max_chars, overlap_paras)