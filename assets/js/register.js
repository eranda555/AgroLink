"use strict";

const role = document.querySelector("select[name=role]");
const type = document.querySelector("select[name=buyer_type]");
const business = document.querySelector("input[name=business]");

function showBuyerFields() {
  const isBuyer = role.value === "buyer";
  const needsBusiness = isBuyer && type.value === "business";
  type.closest("label").hidden = !isBuyer;
  business.closest("label").hidden = !needsBusiness;
  business.required = needsBusiness;
}
role.addEventListener("change", showBuyerFields);
type.addEventListener("change", showBuyerFields);
showBuyerFields();
