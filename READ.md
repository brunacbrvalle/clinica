# Plano de Desenvolvimento - Abas Profissionais, Agendamento, Configurações

## ✅ Status Atual
- [x] Dashboard, Pacientes, Estoque, Financeiro funcionais
- [x] Links sidebar corrigidos (index.php, pacientes.html)

## 📋 Passos Restantes (Prioridade Alta → Baixa)

### 1. ✅ **config.php** (Centralizado)
```
✅ Criado com getConnection()
Próximo: Migrar outros arquivos
```

### 2. ✅ **Profissionais** (profissionais.php)
```
✅ CRUD completo + auto-tabela
Sidebar atualizado
```

### 3. ✅ **Agendamentos** (agendamentos.php)
```
✅ CRUD + filtros data/profissional + stats próximos 7 dias
Sidebar completa
```

### 4. ✅ **Configurações** (configuracoes.php)
```
✅ CRUD config + backup SQL download
Dados padrão + form intuitivo
Sidebar completa
```

### 5. **Melhorias Dashboard** (index.php)
```
Stats reais:
- Procedimentos mês (financeiro)
- Agendamentos hoje/semana
- Profissionais ativos
Atualizar cards hardcode
```

## 🔧 Followup Steps
1. Confirmar aprovação plano
2. `npm install` não necessário (PHP puro)
3. Teste cada aba
4. Git commit
5. Responsivo mobile

**Aprovar plano? Priorizar profissionais primeiro?**

