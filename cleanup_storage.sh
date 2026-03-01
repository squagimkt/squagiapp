#!/bin/bash
# Script para limpar storage/app/public mantendo apenas .gitkeep

STORAGE_PATH="storage/app/public"

echo "╔═══════════════════════════════════════════════════════════╗"
echo "║      LIMPEZA DE STORAGE/APP/PUBLIC                        ║"
echo "╚═══════════════════════════════════════════════════════════╝"
echo ""

if [ ! -d "$STORAGE_PATH" ]; then
    echo "❌ Pasta $STORAGE_PATH não encontrada!"
    exit 1
fi

echo "📁 Direórios em $STORAGE_PATH:"
ls -la "$STORAGE_PATH" 2>/dev/null | awk '{print "   " $0}'

echo ""
echo "🗑️  Deletando conteúdo..."
echo ""

# Contar arquivos/pastas antes
COUNT_BEFORE=$(find "$STORAGE_PATH" -type f ! -name ".gitkeep" 2>/dev/null | wc -l)

# Deletar tudo exceto .gitkeep
find "$STORAGE_PATH" -type f ! -name ".gitkeep" -delete 2>/dev/null
find "$STORAGE_PATH" -type d -empty -delete 2>/dev/null

# Contar após
COUNT_AFTER=$(find "$STORAGE_PATH" -type f ! -name ".gitkeep" 2>/dev/null | wc -l)

echo "✅ Limpeza concluída!"
echo ""
echo "📊 Estatísticas:"
echo "   • Arquivos deletados: $COUNT_BEFORE"
echo "   • Arquivos restantes: $COUNT_AFTER"
echo ""
echo "📁 Conteúdo final:"
ls -la "$STORAGE_PATH" 2>/dev/null | awk '{print "   " $0}'
