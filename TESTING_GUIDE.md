# Testing Guide - Edit Estimate Feature

## Quick Test Steps

### Test 1: Create Estimate with Items
**Objective**: Verify that items are created and saved

1. Open your application in browser
2. Go to **Estimates > Create**
3. Fill in the form:
   - Company: Select "Squagi Ltda."
   - Type: "Avulso"
   - Invoice Date: Today's date
   - Due Date: Tomorrow's date
4. Add at least 2 items:
   - Item 1: Name="Projeto", Unit=1, Value="1000,00"
   - Item 2: Name="Suporte", Unit=1, Value="200,00"
5. Click **"Criar"** button
6. ✅ Should see success toast "Orçamento criado"
7. Verify estimate appears in list

### Test 2: Browser Console Verification
**Objective**: Verify payload structure in frontend

1. Before clicking "Criar", press **F12** to open Developer Tools
2. Go to **Console** tab
3. Add the items and click "Criar"
4. Look for message: **`=== ESTIMATE PAYLOAD ===`**
5. Expand the payload object
6. Verify `items` array contains your items with structure:
   ```javascript
   items: [
     { name: "Projeto", unit: 1, value: "1000,00", tax_id: [], tax: null, ... },
     { name: "Suporte", unit: 1, value: "200,00", tax_id: [], tax: null, ... }
   ]
   ```
7. ✅ Items array should be populated

### Test 3: Database Verification
**Objective**: Verify items are persisted

1. Open terminal in workspace directory
2. Run: `php check_items.php`
3. Look for the newly created estimate (highest ID)
4. Verify output shows:
   ```
   Estimate ID [X]:
     - Item 1: "Projeto" (value: 1000)
     - Item 2: "Suporte" (value: 200)
   ```
5. ✅ Items should be in database

### Test 4: Edit Estimate - Load Items
**Objective**: Verify items load in Edit screen

1. Go to **Estimates** list
2. Find the estimate you just created
3. Click the edit button (pencil icon)
4. ✅ Form should pre-fill with:
   - Company selected
   - Dates filled in
   - **Items section should show both items in the list below**
5. Open **F12 Console** again
6. Look for: **`====== EDIT.VUE DEBUG ======`**
7. Check logs show:
   ```
   Items ref value: Array(2)
   Items length: 2
   ```
8. ✅ Items should be visible and count should be 2

### Test 5: Edit Estimate - Modify Items
**Objective**: Verify item updates

1. In the Edit screen from Test 4:
2. Find the first item row ("Projeto")
3. Click on the value field (should show "1000,00")
4. Change it to "1500,00"
5. Click **"Atualizar"** button
6. ✅ Should see success toast "Orçamento atualizado"
7. Verify return to estimates list

### Test 6: Database Verification After Update
**Objective**: Verify modified items persisted

1. Run: `php check_items.php` again
2. Find the same estimate ID
3. Verify item value changed:
   ```
   Estimate ID [X]:
     - Item 1: "Projeto" (value: 1500)  ← Changed from 1000
     - Item 2: "Suporte" (value: 200)
   ```
4. ✅ Modified value should be in database

### Test 7: Edit Estimate - Add Item
**Objective**: Verify adding new items during edit

1. Go to Estimates list
2. Edit the same estimate again
3. In the item editor section at top, fill:
   - Name: "Manutenção"
   - Unit: 2
   - Value: "50,00"
4. Click the **✓** button to add
5. Verify item appears in the items list below
6. Click **"Atualizar"**
7. ✅ Should see success message

### Test 8: Database Verification After Adding Item
**Objective**: Verify new item persisted

1. Run: `php check_items.php` again
2. Check the estimate now has 3 items:
   ```
   Estimate ID [X]:
     - Item 1: "Projeto" (value: 1500)
     - Item 2: "Suporte" (value: 200)
     - Item 3: "Manutenção" (value: 100)  ← New item
   ```
3. ✅ Item count should be 3

### Test 9: Edit Estimate - Remove Item
**Objective**: Verify item deletion

1. Edit the estimate again
2. Find an item row (e.g., "Manutenção")
3. Click the **✗** button on the right
4. Item should disappear from list
5. Click **"Atualizar"**
6. ✅ Should see success message

### Test 10: Database Verification After Removing Item
**Objective**: Verify deletion persisted

1. Run: `php check_items.php` again
2. Check the estimate now has 2 items again:
   ```
   Estimate ID [X]:
     - Item 1: "Projeto" (value: 1500)
     - Item 2: "Suporte" (value: 200)
   ```
3. ✅ Item count should be 2

## Console Log Reference

### Create.vue Console Output
```javascript
=== ESTIMATE PAYLOAD === Object
├─ company_id: 1
├─ type: "Avulso"
├─ items: Array(2)
│  ├─ 0: {name: "Projeto", unit: 1, value: "1000,00", ...}
│  └─ 1: {name: "Suporte", unit: 1, value: "200,00", ...}
└─ ...other fields

Items being sent: Array(2) [...]
```

### Edit.vue Console Output
```javascript
====== EDIT.VUE DEBUG ======
├─ Estimate object: {id: 27, company_id: 1, ...}
├─ estimate.estimateItems: Array(2)
├─ estimate.estimate_items: Array(2)
├─ Items ref value: Array(2)
└─ Items length: 2
```

### Laravel Log Output
Check: `storage/logs/laravel.log`

```
[INFO] EstimateController@store - Items received
  └─ count: 2
  └─ items: [{"name":"Projeto",...},{"name":"Suporte",...}]

[INFO] EstimateController@edit - Sending to Vue
  └─ estimateItems_count: 2
  └─ estimateItems_data: [...]

[INFO] EstimateController@update - Updating items
  └─ estimate_id: 27
  └─ items_count: 2
  └─ items: [...]
```

## Troubleshooting

### Items not showing in Edit screen
**Check**:
1. Open Edit screen
2. Press F12, go to Console
3. Look for `====== EDIT.VUE DEBUG ======`
4. Check `Items length:` value
5. If it's 0, items weren't created initially

**Solution**: Go back to create and verify items were added before clicking "Criar"

### Update failing with error
**Check**:
1. Open console (F12)
2. Check for error message
3. Open Laravel logs: `storage/logs/laravel.log`
4. Look for `EstimateController@update error`

**Common issues**:
- Missing company selection → Select a company
- No due date → Set a due date
- Invalid item data → Verify all items have name and value

### Items show in console but not in form
**Likely cause**: Vue component not rendering properly

**Solution**:
1. Hard refresh page (Ctrl+Shift+R)
2. Clear browser cache
3. Check browser console for JS errors

## Success Criteria

✅ All 10 tests pass → Feature is fully functional

## Next: Production Deployment

Once testing is complete:
1. Clear application cache: `php artisan cache:clear`
2. Optimize autoloader: `php artisan optimize`
3. Test in production environment
4. Document any customizations needed
