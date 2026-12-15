/***************************************************************************
 *                (C) Copyright 2015-2023 - Faiumoni e. V.                 *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { ui } from "../UI";
import { Client } from "../../Client";
import { DialogContentComponent } from "../toolkit/DialogContentComponent";
import { LoginDialog } from "./LoginDialog";

import { marauroa } from "marauroa"

/**
 * a dialog to enter username and password
 */
export class CreateAccountDialog extends DialogContentComponent {

	constructor() {
		super("createaccountdialog-template");
		for (const type of ["keydown", "keyup", "keypress"]) {
			this.componentElement.addEventListener(type, (event) => event.stopPropagation());
		}
		this.child("form")!.addEventListener("submit", (event: Event) => {
			event.preventDefault();
			let username = (this.child("#username") as HTMLInputElement).value.trim().toLowerCase();
			let password = (this.child("#password") as HTMLInputElement).value;
			let passwordRepeat = (this.child("#passwordrepeat") as HTMLInputElement).value;
			let email = (this.child("#email") as HTMLInputElement).value;
			if (!username || !password || !passwordRepeat) {
				alert("Preencha todos os campos obrigatórios.");
				return;
			}
			if (password != passwordRepeat) {
				alert("As senhas não coincidem.");
				return;
			}
			const submit = this.child("input[type=submit]") as HTMLInputElement;
			if (submit.disabled) return;
			submit.disabled = true;
			const status = this.child("#velkron-registration-status");
			if (status) status.textContent = "Criando sua conta...";
			Client.get().registration = {username, password};
			marauroa.clientFramework.createAccount(username, password, email);
		});

		this.child("a")!.addEventListener("click", (event: Event) => {
			event.preventDefault();
			if (window.location.pathname.endsWith("/criar-conta.html")) {
				window.location.assign("/stendhal.html");
				return;
			}
			this.close();
			ui.createSingletonFloatingWindow(
				"Entrar",
				new LoginDialog(),
				100, 50);
		});
	}


}
